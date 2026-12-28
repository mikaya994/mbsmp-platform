@extends('layouts.public')
@section('title', 'Request Submitted')
@section('content')
@php $biz = $site['business']; @endphp
<section class="pub-section">
    <div class="container" style="max-width: 680px;">
        <div class="card pub-form-card text-center"><div class="card-body p-4 p-md-5">
            <div class="mx-auto mb-3 d-grid" style="width:72px;height:72px;border-radius:50%;place-items:center;background:rgba(22,163,74,.12);color:#16a34a;font-size:2rem"><i class="bi bi-check-circle-fill"></i></div>
            <h1 class="h3 fw-bold mb-1">Request submitted successfully!</h1>
            <p class="text-secondary">{{ $form->success_message ?: 'Thank you, ' . $submission->customer_name . '. We have received your request and will contact you soon.' }}</p>
            <div class="border rounded-4 p-3 my-4" style="border-style: dashed !important;">
                <div class="small text-secondary text-uppercase">Your reference number</div>
                <div class="display-6 fw-bold pub-text-primary" id="refNo">{{ $submission->reference_no }}</div>
                <button type="button" class="btn btn-sm btn-outline-secondary mt-1" data-copy="{{ $submission->reference_no }}"><i class="bi bi-clipboard"></i> Copy</button>
            </div>
            <p class="small text-secondary">Save this reference number. You will need it together with your phone number ({{ $submission->customer_phone }}) to track your request — no account required.</p>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <a href="{{ route('site.track', $biz->slug) }}" class="btn pub-btn-primary"><i class="bi bi-search me-1"></i>Track your request</a>
                <a href="{{ route('site.home', $biz->slug) }}" class="btn btn-light">Back to home</a>
            </div>
            <div class="small text-secondary mt-3">Service: {{ $submission->form_title }} · Submitted {{ $submission->submitted_at ? $submission->submitted_at->format('M d, Y H:i') : now()->format('M d, Y H:i') }}</div>
        </div></div>
    </div>
</section>
@endsection
@push('scripts')
<script>
document.addEventListener('click', function (e) {
  var btn = e.target.closest('[data-copy]');
  if (!btn) return;
  if (navigator.clipboard) navigator.clipboard.writeText(btn.getAttribute('data-copy')).then(function () { btn.innerHTML = '<i class="bi bi-check2"></i> Copied'; });
});
</script>
@endpush
