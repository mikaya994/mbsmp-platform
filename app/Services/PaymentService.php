<?php

namespace App\Services;

use App\Models\Job;
use App\Models\JobStatusHistory;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public static function record(array $data, User $actor, bool $confirmNow = false): Payment
    {
        return DB::transaction(function () use ($data, $actor, $confirmNow) {
            $job = null;
            if (! empty($data['job_id'])) {
                $job = Job::findOrFail($data['job_id']);
            }

            $payment = Payment::create([
                'business_id' => $job ? $job->business_id : $data['business_id'],
                'job_id' => $job ? $job->id : null,
                'submission_id' => $job ? $job->submission_id : ($data['submission_id'] ?? null),
                'customer_id' => $job && $job->submission ? $job->submission->customer_id : ($data['customer_id'] ?? null),
                'reference_no' => $job && $job->submission ? $job->submission->reference_no : ($data['reference_no'] ?? null),
                'amount_payable' => $data['amount_payable'] ?? ($job && $job->price !== null ? $job->price : 0),
                'amount_paid' => $data['amount_paid'],
                'method' => $data['method'] ?? 'cash',
                'transaction_ref' => $data['transaction_ref'] ?? null,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            if ($confirmNow) {
                self::confirm($payment, $actor);
            }

            ActivityLogger::log('payment.recorded', 'Payment of ' . $payment->amount_paid . ' recorded for ' . ($payment->reference_no ?: 'customer'), $payment);

            return $payment->fresh();
        });
    }

    public static function confirm(Payment $payment, User $actor): Payment
    {
        return DB::transaction(function () use ($payment, $actor) {
            $payable = (float) $payment->amount_payable;
            $paid = (float) $payment->amount_paid;
            $status = $payable > 0 && $paid + 0.009 >= $payable ? 'paid' : ($paid > 0 ? 'partially_paid' : 'pending');

            $payment->update([
                'status' => $status,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            $job = $payment->job;
            if ($job) {
                self::syncJob($job);
                if ($job->fresh()->payment_status === 'paid'
                    && in_array($job->status, ['pending_review', 'under_review', 'accepted', 'awaiting_payment'], true)) {
                    self::changeStatus($job, 'payment_confirmed', $actor, 'Payment confirmed automatically');
                }
            }

            $businessForNotify = $job ? $job->business : \App\Models\Business::find($payment->business_id);
            if ($businessForNotify) {
                NotificationService::notifyBusinessAdmins(
                    $businessForNotify,
                    'payment_recorded',
                    'Payment confirmed',
                    'Payment of ' . number_format((float) $payment->amount_paid, 2) . ' confirmed for ' . ($payment->reference_no ?: 'request'),
                    ['payment_id' => $payment->id],
                    $job ? route('admin.payments.edit', $payment->id) : null
                );
            }

            ActivityLogger::log('payment.confirmed', 'Payment #' . $payment->id . ' confirmed (' . $status . ')', $payment);

            return $payment->fresh();
        });
    }

    public static function refund(Payment $payment, User $actor): Payment
    {
        return DB::transaction(function () use ($payment, $actor) {
            $payment->update(['status' => 'refunded']);
            if ($payment->job) {
                self::syncJob($payment->job);
            }
            ActivityLogger::log('payment.refunded', 'Payment #' . $payment->id . ' refunded', $payment);

            return $payment->fresh();
        });
    }

    public static function syncJob(Job $job): void
    {
        $activePayments = Payment::withoutGlobalScopes()
            ->where('job_id', $job->id)
            ->whereIn('status', ['paid', 'partially_paid'])
            ->get();

        $payable = $job->price !== null ? (float) $job->price : 0.0;
        $recordedPayable = Payment::withoutGlobalScopes()->where('job_id', $job->id)->max('amount_payable');
        $payable = max($payable, (float) $recordedPayable);
        $paid = (float) $activePayments->sum('amount_paid');

        if ($job->price === null && $payable > 0) {
            $job->price = $payable;
        }

        if ($paid <= 0) {
            $hasRefund = Payment::withoutGlobalScopes()->where('job_id', $job->id)->where('status', 'refunded')->exists();
            $hasFailed = Payment::withoutGlobalScopes()->where('job_id', $job->id)->where('status', 'failed')->exists();
            $status = $hasRefund ? 'refunded' : ($hasFailed ? 'failed' : 'pending');
        } elseif ($payable > 0 && $paid + 0.009 >= $payable) {
            $status = 'paid';
        } else {
            $status = 'partially_paid';
        }

        $job->payment_status = $status;
        $job->save();
    }

    public static function changeStatus(Job $job, string $toStatus, ?User $actor, ?string $note = null): Job
    {
        $from = $job->status;
        $job->status = $toStatus;
        if ($toStatus === 'completed' && ! $job->completed_at) {
            $job->completed_at = now();
        }
        if ($toStatus === 'delivered') {
            $job->delivered_at = now();
        }
        $job->save();

        JobStatusHistory::create([
            'business_id' => $job->business_id,
            'job_id' => $job->id,
            'submission_id' => $job->submission_id,
            'from_status' => $from,
            'to_status' => $toStatus,
            'note' => $note,
            'changed_by' => $actor ? $actor->id : null,
            'created_at' => now(),
        ]);

        return $job;
    }
}
