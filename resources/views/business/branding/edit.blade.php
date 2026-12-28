@extends('layouts.app')
@section('title', 'Branding & Public Website')
@section('content')
@if ($hasDraft)
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-pencil-square me-1"></i>You have an unpublished draft. <a href="{{ route('admin.branding.preview') }}" target="_blank" class="fw-semibold">Preview draft</a></span>
        <form method="POST" action="{{ route('admin.branding.discard') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Discard draft</button></form>
    </div>
@endif
<form method="POST" action="{{ route('admin.branding.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-palette me-1"></i>Theme & colors</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label fw-semibold">Primary color</label><input type="color" name="primary_color" value="{{ $values['primary_color'] ?? '#2563eb' }}" class="form-control form-control-color w-100"></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Secondary color</label><input type="color" name="secondary_color" value="{{ $values['secondary_color'] ?? '#0f172a' }}" class="form-control form-control-color w-100"></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Background color</label><input type="color" name="background_color" value="{{ $values['background_color'] ?? '#f8fafc' }}" class="form-control form-control-color w-100"></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Font preference</label>
                            <select name="font_family" class="form-select">
                                @foreach (['system' => 'System (clean sans)', 'inter' => 'Inter / modern sans', 'serif' => 'Classic serif', 'mono' => 'Monospace', 'rounded' => 'Rounded sans'] as $k => $v)
                                    <option value="{{ $k }}" @selected(($values['font_family'] ?? 'system') === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8"><label class="form-label fw-semibold">Welcome message (hero)</label><input name="welcome_message" value="{{ old('welcome_message', $values['welcome_message']) }}" class="form-control" placeholder="Welcome to ..."></div>
                        <div class="col-md-4"><label class="form-label fw-semibold">Welcome message (Kiswahili)</label><input name="welcome_message_sw" value="{{ old('welcome_message_sw', $values['welcome_message_sw'] ?? '') }}" class="form-control" placeholder="Karibu ..."></div>
                    </div>
                </div>
            </div>
            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-images me-1"></i>Logo, favicon & banner</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Logo</label>
                            @if (! empty($values['logo']))<div class="mb-2"><img src="{{ asset($values['logo']) }}" alt="Logo" class="img-fluid border rounded p-2 bg-white" style="max-height:70px"></div>
                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="rl"><label class="form-check-label small" for="rl">Remove logo</label></div>@endif
                            <input type="file" name="logo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Favicon</label>
                            @if (! empty($values['favicon']))<div class="mb-2"><img src="{{ asset($values['favicon']) }}" alt="Favicon" class="img-fluid border rounded p-2 bg-white" style="max-height:48px"></div>
                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="remove_favicon" value="1" id="rf"><label class="form-check-label small" for="rf">Remove favicon</label></div>@endif
                            <input type="file" name="favicon" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.ico,.webp">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Website banner</label>
                            @if (! empty($values['banner']))<div class="mb-2"><img src="{{ asset($values['banner']) }}" alt="Banner" class="img-fluid border rounded" style="max-height:70px"></div>
                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="remove_banner" value="1" id="rb"><label class="form-check-label small" for="rb">Remove banner</label></div>@endif
                            <input type="file" name="banner" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-file-text me-1"></i>Website content & contact</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label fw-semibold">Business description (hero & footer)</label><textarea name="description" class="form-control" rows="2">{{ old('description', $values['description']) }}</textarea></div>
                        <div class="col-12"><label class="form-label fw-semibold">Business description (Kiswahili)</label><textarea name="description_sw" class="form-control" rows="2">{{ old('description_sw', $values['description_sw'] ?? '') }}</textarea></div>
                        <div class="col-12"><label class="form-label fw-semibold">About us text</label><textarea name="about_text" class="form-control" rows="4">{{ old('about_text', $values['about_text']) }}</textarea></div>
                        <div class="col-12"><label class="form-label fw-semibold">About us text (Kiswahili)</label><textarea name="about_text_sw" class="form-control" rows="4">{{ old('about_text_sw', $values['about_text_sw'] ?? '') }}</textarea></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Contact email</label><input type="email" name="contact_email" value="{{ old('contact_email', $values['contact_email']) }}" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Contact phone</label><input name="contact_phone" value="{{ old('contact_phone', $values['contact_phone']) }}" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">WhatsApp number</label><input name="whatsapp_number" value="{{ old('whatsapp_number', $values['whatsapp_number']) }}" class="form-control" placeholder="e.g. +255712345678"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">Physical address</label><input name="address" value="{{ old('address', $values['address']) }}" class="form-control"></div>
                        <div class="col-12"><label class="form-label fw-semibold">Footer information</label><textarea name="footer_text" class="form-control" rows="2">{{ old('footer_text', $values['footer_text']) }}</textarea></div>
                        <div class="col-12"><label class="form-label fw-semibold">Footer information (Kiswahili)</label><textarea name="footer_text_sw" class="form-control" rows="2">{{ old('footer_text_sw', $values['footer_text_sw'] ?? '') }}</textarea></div>
                    </div>
                </div>
            </div>
            <div class="card shadow-soft">
                <div class="card-header"><i class="bi bi-share me-1"></i>Social media links</div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach (['facebook' => 'Facebook', 'twitter' => 'Twitter / X', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'website' => 'Other website'] as $net => $label)
                            <div class="col-md-6"><label class="form-label fw-semibold">{{ $label }}</label><input type="url" name="social_links[{{ $net }}]" value="{{ old('social_links.' . $net, $values['social_links'][$net] ?? '') }}" class="form-control" placeholder="https://"></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card shadow-soft" style="position: sticky; top: 80px;">
                <div class="card-header"><i class="bi bi-eye me-1"></i>Preview & publish</div>
                <div class="card-body">
                    <div class="rounded-3 p-3 mb-3 text-white" style="background: linear-gradient(135deg, {{ $values['primary_color'] ?? '#2563eb' }}, {{ $values['secondary_color'] ?? '#0f172a' }});">
                        <div class="small opacity-75">Preview swatch</div>
                        <div class="fw-bold fs-5">{{ $business->name }}</div>
                        <div class="small">{{ $values['welcome_message'] ?: 'Your welcome message appears here' }}</div>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="{{ route('admin.branding.preview') }}" target="_blank" class="btn btn-outline-primary"><i class="bi bi-eye me-1"></i>Preview website</a>
                        <button type="submit" name="action" value="draft" class="btn btn-outline-secondary"><i class="bi bi-save me-1"></i>Save draft</button>
                        <button type="submit" name="action" value="publish" class="btn btn-success"><i class="bi bi-globe2 me-1"></i>Save & publish</button>
                        <a href="{{ url('/' . $business->slug) }}" target="_blank" class="btn btn-light"><i class="bi bi-box-arrow-up-right me-1"></i>Open live website</a>
                    </div>
                    <hr>
                    <div class="small text-secondary">
                        Last published: {{ $branding->published_at ? $branding->published_at->format('M d, Y H:i') : 'Never' }}.
                        Saving a draft lets you preview changes without affecting the live website until you publish.
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
