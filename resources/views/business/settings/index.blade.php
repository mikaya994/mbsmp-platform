@extends('layouts.app')
@section('title', 'Business Settings')
@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf @method('PUT')
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-soft h-100">
                <div class="card-header"><i class="bi bi-building me-1"></i>Business profile</div>
                <div class="card-body">
                    <div class="mb-3"><label class="form-label fw-semibold">Business name</label><input name="name" value="{{ old('name', $business->name) }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Email</label><input type="email" name="email" value="{{ old('email', $business->email) }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Phone</label><input name="phone" value="{{ old('phone', $business->phone) }}" class="form-control"></div>
                    <div class="mb-3"><label class="form-label fw-semibold">Address</label><input name="address" value="{{ old('address', $business->address) }}" class="form-control"></div>
                    <div class="alert alert-light border small mb-0">Public website: <a href="{{ url('/' . $business->slug) }}" target="_blank">{{ url('/' . $business->slug) }}</a> — edit colors, logo and content in <a href="{{ route('admin.branding.edit') }}">Branding</a>.</div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-soft h-100">
                <div class="card-header"><i class="bi bi-sliders me-1"></i>Operations</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label fw-semibold">Currency</label><input name="currency" value="{{ old('currency', $business->settings->currency) }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Timezone</label><input name="timezone" value="{{ old('timezone', $business->settings->timezone) }}" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Reference prefix</label><input name="reference_prefix" value="{{ old('reference_prefix', $business->settings->reference_prefix) }}" class="form-control" maxlength="8" placeholder="e.g. ACC"><div class="form-text">Used for request numbers like ACC-{{ date('Y') }}-00001. Leave blank for auto.</div></div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold d-block">Options</label>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="submission_enabled" value="1" id="se" @checked(old('submission_enabled', $business->settings->submission_enabled))><label class="form-check-label" for="se">Accept public submissions</label></div>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="notify_new_request" value="1" id="nnr" @checked(old('notify_new_request', $business->settings->notify_new_request))><label class="form-check-label" for="nnr">Notify on new requests</label></div>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="notify_subscription" value="1" id="ns" @checked(old('notify_subscription', $business->settings->notify_subscription))><label class="form-check-label" for="ns">Subscription alerts</label></div>
                        </div>
                        <div class="col-12"><label class="form-label fw-semibold">Payment instructions (shown on tracking page)</label><textarea name="payment_instructions" class="form-control" rows="3" placeholder="e.g. Lipa Namba 123456 — Business Name. Send the reference number as payment note.">{{ old('payment_instructions', $business->settings->payment_instructions) }}</textarea></div>
                        <div class="col-12"><label class="form-label fw-semibold">Maintenance message (shown when submissions are disabled)</label><input name="maintenance_message" value="{{ old('maintenance_message', $business->settings->maintenance_message) }}" class="form-control"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card shadow-soft">
                <div class="card-header"><i class="bi bi-search me-1"></i>Public website SEO</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-5"><label class="form-label fw-semibold">Meta title</label><input name="meta_title" value="{{ old('meta_title', $business->settings->meta_title) }}" class="form-control"></div>
                        <div class="col-md-7"><label class="form-label fw-semibold">Meta description</label><input name="meta_description" value="{{ old('meta_description', $business->settings->meta_description) }}" class="form-control"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="mt-4"><button class="btn btn-primary btn-lg"><i class="bi bi-check2 me-1"></i>Save settings</button></div>
</form>
@endsection
