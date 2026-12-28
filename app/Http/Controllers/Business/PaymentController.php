<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\Payment;
use App\Services\ActivityLogger;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $businessId = $request->user()->business_id;
        $query = Payment::with(['job.submission', 'recorder', 'confirmer'])->latest('payment_date')->latest('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($method = $request->query('method')) {
            $query->where('method', $method);
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('reference_no', 'like', "%{$q}%")->orWhere('transaction_ref', 'like', "%{$q}%");
            });
        }
        if ($from = $request->query('from')) {
            $query->whereDate('payment_date', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('payment_date', '<=', $to);
        }

        $totals = [
            'paid' => (float) (clone $query)->whereIn('status', ['paid', 'partially_paid'])->sum('amount_paid'),
            'payable' => (float) (clone $query)->sum('amount_payable'),
            'count' => (clone $query)->count(),
        ];
        $payments = $query->paginate(15)->withQueryString();

        return view('business.payments.index', compact('payments', 'totals'));
    }

    public function create(Request $request)
    {
        $businessId = $request->user()->business_id;
        $jobs = Job::with(['submission'])->whereNotIn('status', ['cancelled', 'rejected'])->latest()->get();
        $payment = new Payment(['payment_date' => now()->toDateString(), 'method' => 'cash', 'status' => 'pending']);
        $selectedJobId = (int) $request->query('job_id');

        return view('business.payments.form', compact('jobs', 'payment', 'selectedJobId'));
    }

    public function store(Request $request)
    {
        $businessId = $request->user()->business_id;
        $data = $this->validated($request, $businessId, true);
        $canConfirm = $request->boolean('confirm') && $request->user()->hasPermission('payments.confirm');
        $payment = PaymentService::record($data + ['business_id' => $businessId], $request->user(), $canConfirm);

        if ($request->boolean('confirm') && ! $canConfirm) {
            return redirect()->route('admin.payments.edit', $payment)->with('warning', 'Payment recorded as pending. You do not have permission to confirm payments.');
        }

        return redirect()->route('admin.payments.edit', $payment)->with('success', 'Payment recorded' . ($canConfirm ? ' and confirmed.' : ' (pending confirmation).'));
    }

    public function edit(Request $request, Payment $payment)
    {
        $businessId = $request->user()->business_id;
        abort_unless((int) $payment->business_id === (int) $businessId, 404);
        $payment->load(['job.submission', 'recorder', 'confirmer']);
        $jobs = Job::with(['submission'])->whereNotIn('status', ['cancelled', 'rejected'])->latest()->get();

        return view('business.payments.form', ['payment' => $payment, 'jobs' => $jobs, 'selectedJobId' => $payment->job_id]);
    }

    public function update(Request $request, Payment $payment)
    {
        abort_unless((int) $payment->business_id === (int) $request->user()->business_id, 404);
        if ($payment->status === 'refunded') {
            return back()->withErrors(['payment' => 'Refunded payments cannot be edited.']);
        }
        $data = $this->validated($request, $request->user()->business_id, false);
        $payment->update([
            'amount_payable' => $data['amount_payable'] ?? $payment->amount_payable,
            'amount_paid' => $data['amount_paid'],
            'method' => $data['method'],
            'transaction_ref' => $data['transaction_ref'] ?? null,
            'payment_date' => $data['payment_date'],
            'notes' => $data['notes'] ?? null,
        ]);
        if (in_array($payment->status, ['paid', 'partially_paid'], true)) {
            $payable = (float) $payment->amount_payable;
            $paid = (float) $payment->amount_paid;
            $payment->update(['status' => ($payable > 0 && $paid + 0.009 >= $payable) ? 'paid' : ($paid > 0 ? 'partially_paid' : 'pending')]);
        }
        if ($payment->job) {
            PaymentService::syncJob($payment->job);
        }
        ActivityLogger::log('payment.updated', 'Payment #' . $payment->id . ' updated', $payment);

        return back()->with('success', 'Payment updated.');
    }

    public function confirm(Request $request, Payment $payment)
    {
        abort_unless((int) $payment->business_id === (int) $request->user()->business_id, 404);
        if ($payment->status === 'refunded') {
            return back()->withErrors(['payment' => 'Refunded payments cannot be confirmed.']);
        }
        PaymentService::confirm($payment, $request->user());

        return back()->with('success', 'Payment confirmed.');
    }

    public function refund(Request $request, Payment $payment)
    {
        abort_unless((int) $payment->business_id === (int) $request->user()->business_id, 404);
        PaymentService::refund($payment, $request->user());

        return back()->with('success', 'Payment marked as refunded.');
    }

    public function markFailed(Request $request, Payment $payment)
    {
        abort_unless((int) $payment->business_id === (int) $request->user()->business_id, 404);
        if ($payment->status === 'pending') {
            $payment->update(['status' => 'failed']);
            if ($payment->job) {
                PaymentService::syncJob($payment->job);
            }
            ActivityLogger::log('payment.failed', 'Payment #' . $payment->id . ' marked as failed', $payment);
        }

        return back()->with('success', 'Payment marked as failed.');
    }

    public function destroy(Request $request, Payment $payment)
    {
        abort_unless((int) $payment->business_id === (int) $request->user()->business_id, 404);
        if (! in_array($payment->status, ['pending', 'failed'], true)) {
            return back()->withErrors(['payment' => 'Only pending or failed payments can be deleted. Use Refund for confirmed payments.']);
        }
        $job = $payment->job;
        $payment->delete();
        if ($job) {
            PaymentService::syncJob($job);
        }
        ActivityLogger::log('payment.deleted', 'Pending payment deleted', null, ['payment_id' => $payment->id]);

        return redirect()->route('admin.payments.index')->with('success', 'Payment deleted.');
    }

    private function validated(Request $request, int $businessId, bool $withJob): array
    {
        return $request->validate([
            'job_id' => [$withJob ? 'required' : 'nullable', 'integer', Rule::exists('jobs', 'id')->where('business_id', $businessId)],
            'amount_payable' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'amount_paid' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'transaction_ref' => ['nullable', 'string', 'max:120'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'confirm' => ['nullable', 'boolean'],
        ]);
    }
}
