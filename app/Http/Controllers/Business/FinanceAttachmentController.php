<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\StockPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FinanceAttachmentController extends Controller
{
    public function expense(Request $request, Expense $expense)
    {
        abort_unless((int) $expense->business_id === (int) $request->user()->business_id, 404);
        abort_unless($expense->attachment_path && Storage::disk('local')->exists($expense->attachment_path), 404);

        return Storage::disk('local')->download($expense->attachment_path);
    }

    public function purchase(Request $request, StockPurchase $purchase)
    {
        abort_unless((int) $purchase->business_id === (int) $request->user()->business_id, 404);
        abort_unless($purchase->receipt_path && Storage::disk('local')->exists($purchase->receipt_path), 404);

        return Storage::disk('local')->download($purchase->receipt_path);
    }
}
