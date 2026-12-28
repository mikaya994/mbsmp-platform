<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use App\Models\FinancialAuditLog;
use App\Models\Service;
use App\Models\StockPurchase;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\PaymentMethods;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StockPurchaseController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $query = StockPurchase::with(['category', 'recorder', 'reverser'])->where('business_id', $businessId);
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('product_name', 'like', "%{$q}%")->orWhere('supplier', 'like', "%{$q}%")->orWhere('reference', 'like', "%{$q}%");
            });
        }
        if ($categoryId = $request->query('category_id')) {
            $query->where('expense_category_id', (int) $categoryId);
        }
        if ($status = $request->query('payment_status')) {
            $query->where('payment_status', $status);
        }
        if ($from = $request->query('from')) {
            $query->whereDate('purchase_date', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('purchase_date', '<=', $to);
        }

        $purchases = $query->orderByDesc('purchase_date')->orderByDesc('id')->paginate(15)->withQueryString();
        $summary = (clone $query)->reorder()->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN total_cost ELSE 0 END), 0) as total_cost, COALESCE(SUM(CASE WHEN status = ? THEN amount_paid ELSE 0 END), 0) as paid', [StockPurchase::STATUS_POSTED, StockPurchase::STATUS_POSTED])->first();
        $categories = ExpenseCategory::where('business_id', $businessId)->orderBy('name')->get();

        return view('business.purchases.index', compact('purchases', 'summary', 'categories'));
    }

    public function create(Request $request)
    {
        $businessId = $request->user()->business_id;
        $categories = ExpenseCategory::where('business_id', $businessId)->orderBy('name')->get();
        $purchase = new StockPurchase(['purchase_date' => now()->toDateString(), 'quantity' => 1, 'payment_status' => StockPurchase::PAYMENT_UNPAID, 'amount_paid' => 0]);

        return view('business.purchases.form', compact('categories', 'purchase'));
    }

    public function store(Request $request)
    {
        $businessId = $request->user()->business_id;
        $data = $this->validated($request, $businessId);
        $purchase = DB::transaction(function () use ($data, $businessId, $request) {
            $payload = $this->payload($data, $request);
            $payload['business_id'] = $businessId;
            $payload['recorded_by'] = $request->user()->id;
            $payload['status'] = StockPurchase::STATUS_POSTED;
            $purchase = StockPurchase::create($payload);
            FinancialAuditLog::record($businessId, $purchase, 'created', $request->user()->id, $purchase->only(['product_name', 'quantity', 'unit_price', 'total_cost', 'amount_paid', 'payment_status', 'supplier', 'purchase_date']));

            return $purchase;
        });
        ActivityLogger::log('stock_purchase.recorded', 'Stock purchase "' . $purchase->product_name . '" of ' . $purchase->total_cost . ' recorded', $purchase);

        return redirect()->route('admin.purchases.index')->with('success', __('finance.flash.purchase_recorded'));
    }

    public function edit(Request $request, StockPurchase $purchase)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $purchase->business_id === (int) $businessId, 404);
        if ($purchase->isReversed()) {
            return redirect()->route('admin.purchases.index')->with('warning', __('finance.flash.reversed_locked'));
        }
        $categories = ExpenseCategory::where('business_id', $businessId)->orderBy('name')->get();

        return view('business.purchases.form', compact('categories', 'purchase'));
    }

    public function update(Request $request, StockPurchase $purchase)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $purchase->business_id === (int) $businessId, 404);
        if ($purchase->isReversed()) {
            return back()->with('warning', __('finance.flash.reversed_locked'));
        }
        $data = $this->validated($request, $businessId);
        $before = $purchase->only(['product_name', 'quantity', 'unit_price', 'total_cost', 'amount_paid', 'payment_status', 'supplier', 'purchase_date']);

        DB::transaction(function () use ($purchase, $data, $request, $businessId, $before) {
            $payload = $this->payload($data, $request);
            if ($request->boolean('remove_receipt') && $purchase->receipt_path) {
                Storage::disk('local')->delete($purchase->receipt_path);
                $payload['receipt_path'] = null;
            }
            $purchase->update($payload);
            FinancialAuditLog::record($businessId, $purchase, 'updated', $request->user()->id, [
                'before' => $before,
                'after' => $purchase->only(['product_name', 'quantity', 'unit_price', 'total_cost', 'amount_paid', 'payment_status', 'supplier', 'purchase_date']),
            ]);
        });
        ActivityLogger::log('stock_purchase.updated', 'Stock purchase "' . $purchase->product_name . '" updated', $purchase);

        return redirect()->route('admin.purchases.index')->with('success', __('finance.flash.purchase_updated'));
    }

    public function reverse(Request $request, StockPurchase $purchase)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $purchase->business_id === (int) $businessId, 404);
        $data = $request->validate(['reversal_reason' => ['nullable', 'string', 'max:255']]);
        if ($purchase->isReversed()) {
            return back()->with('warning', __('finance.flash.already_reversed'));
        }

        DB::transaction(function () use ($purchase, $businessId, $request, $data) {
            $purchase->update([
                'status' => StockPurchase::STATUS_REVERSED,
                'reversed_at' => now(),
                'reversed_by' => $request->user()->id,
                'reversal_reason' => $data['reversal_reason'] ?? null,
            ]);
            FinancialAuditLog::record($businessId, $purchase, 'reversed', $request->user()->id, [
                'total_cost' => (float) $purchase->total_cost,
                'amount_paid' => (float) $purchase->amount_paid,
                'product_name' => $purchase->product_name,
            ], $data['reversal_reason'] ?? null);
        });
        ActivityLogger::log('stock_purchase.reversed', 'Stock purchase #' . $purchase->id . ' reversed', $purchase);

        return back()->with('success', __('finance.flash.purchase_reversed'));
    }

    private function validated(Request $request, int $businessId): array
    {
        return $request->validate([
            'product_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'unit' => ['nullable', 'string', 'max:30'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'expense_category_id' => ['nullable', 'integer', Rule::exists('expense_categories', 'id')->where('business_id', $businessId)->whereNull('deleted_at')],
            'supplier' => ['nullable', 'string', 'max:150'],
            'purchase_date' => ['required', 'date'],
            'payment_status' => ['required', Rule::in([StockPurchase::PAYMENT_UNPAID, StockPurchase::PAYMENT_PARTIAL, StockPurchase::PAYMENT_PAID])],
            'amount_paid' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'payment_method' => ['nullable', Rule::in(PaymentMethods::allKeys())],
            'reference' => ['nullable', 'string', 'max:120'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }

    private function payload(array $data, Request $request): array
    {
        $total = round((float) $data['quantity'] * (float) $data['unit_price'], 2);
        $paid = (float) ($data['amount_paid'] ?? 0);
        $status = $data['payment_status'];
        if ($status === StockPurchase::PAYMENT_PAID) {
            $paid = $total;
        } elseif ($status === StockPurchase::PAYMENT_UNPAID) {
            $paid = 0.0;
        } else {
            $paid = min($paid, $total);
            if ($paid >= $total) {
                $status = StockPurchase::PAYMENT_PAID;
            } elseif ($paid <= 0) {
                $status = StockPurchase::PAYMENT_UNPAID;
            } else {
                $status = StockPurchase::PAYMENT_PARTIAL;
            }
        }

        $payload = [
            'expense_category_id' => $data['expense_category_id'] ?? null,
            'product_name' => $data['product_name'],
            'description' => $data['description'] ?? null,
            'quantity' => $data['quantity'],
            'unit' => $data['unit'] ?? null,
            'unit_price' => $data['unit_price'],
            'total_cost' => $total,
            'supplier' => $data['supplier'] ?? null,
            'purchase_date' => $data['purchase_date'],
            'payment_status' => $status,
            'amount_paid' => round($paid, 2),
            'payment_method' => $data['payment_method'] ?? null,
            'reference' => $data['reference'] ?? null,
        ];

        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $name = Str::random(24) . '.' . strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $payload['receipt_path'] = $file->storeAs('private/businesses/' . (int) $request->user()->business_id . '/finance/purchases', $name, 'local');
        }

        return $payload;
    }
}
