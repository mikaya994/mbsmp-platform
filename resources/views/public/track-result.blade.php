@extends('layouts.public')
@section('title', 'Request ' . $submission->reference_no)
@section('content')
@php
    $biz = $site['business'];
    $currency = $site['settings']->currency ?? '';
    $progressSteps = ['pending_review','under_review','accepted','awaiting_payment','payment_confirmed','in_progress','completed','ready_for_delivery','delivered'];
    $currentIndex = array_search($submission->status, $progressSteps, true);
    $isCancelled = in_array($submission->status, ['cancelled', 'rejected'], true);
@endphp
<section class="pub-section" style="padding-top: 2.2rem;">
    <div class="container" style="max-width: 960px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div><h1 class="h3 fw-bold mb-0">{{ $submission->reference_no }}</h1><div class="small text-secondary">{{ $submission->form_title }} · submitted {{ $submission->submitted_at ? $submission->submitted_at->format('M d, Y H:i') : '—' }}</div></div>
            <span class="badge fs-6 bg-{{ $submission->statusBadgeClass() }}">{{ $submission->statusLabel() }}</span>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="pub-card p-4 mb-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-signpost-split me-1 pub-text-primary"></i>Progress</h5>
                    @if ($isCancelled)
                        <div class="alert alert-{{ $submission->status === 'rejected' ? 'danger' : 'secondary' }} mb-0">This request was {{ $submission->statusLabel() }}. Please contact us if you have questions.</div>
                    @else
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            @foreach ($progressSteps as $i => $step)
                                <span class="badge rounded-pill {{ $currentIndex !== false && $i <= $currentIndex ? 'pub-btn-primary' : 'bg-light text-dark border' }}" style="{{ $currentIndex !== false && $i <= $currentIndex ? 'background: var(--pub-primary)' : '' }}">{{ \App\Models\FormSubmission::STATUSES[$step] }}</span>
                            @endforeach
                        </div>
                    @endif
                    <div class="timeline mt-3">
                        @foreach ($job ? $job->statusHistories : [] as $history)
                            <div class="timeline-item">
                                <div class="fw-semibold small">{{ \App\Models\FormSubmission::STATUSES[$history->to_status] ?? $history->to_status }}</div>
                                <div class="time">{{ $history->created_at ? $history->created_at->format('M d, Y H:i') : '' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pub-card p-4 mb-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-journal-text me-1 pub-text-primary"></i>Submitted information</h5>
                    <table class="table table-sm mb-0">
                        <tbody>
                        @foreach ($submission->answers as $answer)
                            <tr>
                                <td class="small text-secondary" style="width:42%">{{ $answer->field_label }}</td>
                                <td class="small">
                                    @if ($answer->file_path)
                                        {{ $answer->value === 'Signed' ? 'Signature provided' : 'Document provided' }}
                                    @elseif (\Illuminate\Support\Str::startsWith((string) $answer->value, '['))
                                        {{ implode(', ', json_decode($answer->value, true) ?: []) }}
                                    @else
                                        {{ $answer->value ?: '—' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="pub-card p-4 mb-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-cash-coin me-1 pub-text-primary"></i>Payment</h5>
                    @if ($job)
                        <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary small">Amount payable</span><strong>{{ $currency }} {{ number_format((float) $job->price, 2) }}</strong></div>
                        <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary small">Amount paid</span><strong>{{ $currency }} {{ number_format($job->paidTotal(), 2) }}</strong></div>
                        <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-secondary small">Balance</span><strong>{{ $currency }} {{ number_format($job->balanceDue(), 2) }}</strong></div>
                        <div class="d-flex justify-content-between py-2"><span class="text-secondary small">Payment status</span><span class="badge bg-{{ $job->payment_status === 'paid' ? 'success' : 'warning text-dark' }}">{{ $job->paymentStatusLabel() }}</span></div>
                    @else
                        <div class="small text-secondary">No payment information available.</div>
                    @endif
                    @if (! empty($site['settings']->payment_instructions))
                        <div class="alert alert-light border small mt-3 mb-0"><strong>Payment instructions:</strong><br>{!! nl2br(e($site['settings']->payment_instructions)) !!}</div>
                    @endif
                </div>

                <div class="pub-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-download me-1 pub-text-primary"></i>Delivery</h5>
                    @if ($job && $job->delivery_message)
                        <div class="alert alert-light border small"><strong>Message from {{ $biz->name }}:</strong> {{ $job->delivery_message }}</div>
                    @endif
                    @if ($submission->status === 'delivered' || ($job && $job->delivered_at))
                        <div class="alert alert-success small"><i class="bi bi-check2-circle me-1"></i>Delivered {{ $job->delivered_at ? 'on ' . $job->delivered_at->format('M d, Y H:i') : '' }}.</div>
                    @endif
                    @if ($completedFiles->isNotEmpty())
                        @if ($canDownload)
                            <div class="d-grid gap-2">
                                @foreach ($completedFiles as $file)
                                    <a href="{{ route('site.track.download', [$biz->slug, $submission->reference_no, $file->id]) }}" class="btn btn-outline-primary d-flex justify-content-between align-items-center">
                                        <span class="text-truncate"><i class="bi bi-file-earmark-check me-2"></i>{{ $file->original_name }}</span>
                                        <span class="badge bg-primary rounded-pill">Download</span>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="alert alert-warning small mb-0"><i class="bi bi-lock me-1"></i>Your completed work is ready. Downloads will be enabled once delivery is authorized or payment is confirmed. Please contact us if you have already paid.</div>
                        @endif
                    @else
                        <div class="small text-secondary">No completed files are available yet. You will see download buttons here when your work is ready and authorized.</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="text-center mt-4"><a href="{{ route('site.track', $biz->slug) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Track another request</a></div>
    </div>
</section>
@endsection
