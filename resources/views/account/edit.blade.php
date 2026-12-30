@extends('layouts.app')
@section('title', __('app.account.title'))
@section('content')
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-soft h-100">
                <div class="card-header"><i class="bi bi-person me-1"></i>{{ __('app.account.profile') }}</div>
                <div class="card-body">
                    <div class="row g-2 small mb-3">
                        <div class="col-6"><span class="text-secondary d-block">Username</span><strong>{{ $user->username ?: '—' }}</strong></div>
                        <div class="col-6"><span class="text-secondary d-block">Registered email</span><strong>{{ $user->email }}</strong></div>
                        <div class="col-6"><span class="text-secondary d-block">Role</span><strong>{{ __('app.roles.' . $user->role) }}</strong></div>
                        <div class="col-6"><span class="text-secondary d-block">Business</span><strong>{{ $user->business ? $user->business->name : 'Platform' }}</strong></div>
                        <div class="col-6"><span class="text-secondary d-block">Account status</span><span class="badge bg-{{ $user->status === 'active' ? 'success' : 'danger' }}">{{ ucfirst($user->status) }}</span></div>
                        <div class="col-6"><span class="text-secondary d-block">Member since</span><strong>{{ $user->created_at ? $user->created_at->format('M d, Y') : '—' }}</strong></div>
                        <div class="col-6"><span class="text-secondary d-block">Last login</span><strong>{{ $user->last_login_at ? $user->last_login_at->format('M d, Y H:i') : '—' }}</strong></div>
                        <div class="col-6"><span class="text-secondary d-block">Active mobile tokens</span><strong>{{ $activeTokens }}</strong></div>
                    </div>
                    <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'superadmin.account.update' : 'admin.account.update') }}">
                        @csrf @method('PUT')
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('app.account.full_name') }}</label>
                            <input name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('app.account.email') }}</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('app.account.phone') }}</label>
                            <input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="locale">{{ __('app.account.language') }}</label>
                            <select name="locale" id="locale" class="form-select">
                                @foreach (\App\Support\Locale::SUPPORTED as $code => $label)
                                    <option value="{{ $code }}" @selected(old('locale', \App\Support\Locale::normalize($user->locale) ?: \App\Support\Locale::current()) === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">{{ __('app.account.language_hint') }}</div>
                        </div>
                        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ __('app.account.save_profile') }}</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-soft mb-4">
                <div class="card-header"><i class="bi bi-key me-1"></i>{{ __('app.account.change_password') }}</div>
                <div class="card-body">
                    <form method="POST" action="{{ route(auth()->user()->isSuperAdmin() ? 'superadmin.account.password' : 'admin.account.password') }}">
                        @csrf @method('PUT')
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('app.account.current_password') }}</label>
                            <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                            @error('current_password')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('app.account.new_password') }}</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required minlength="8" autocomplete="new-password">
                            <div class="form-text">At least 8 characters with uppercase and lowercase letters and a number.</div>
                            @error('password')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">{{ __('app.account.confirm_password') }}</label>
                            <input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                        </div>
                        <button class="btn btn-outline-primary"><i class="bi bi-shield-lock me-1"></i>{{ __('app.account.change_password') }}</button>
                    </form>
                </div>
            </div>
            <div class="card shadow-soft">
                <div class="card-header"><i class="bi bi-shield-check me-1"></i>Password recovery &amp; sessions</div>
                <div class="card-body d-grid gap-2">
                    <form method="POST" action="{{ route('account.recovery') }}">
                        @csrf
                        <button class="btn btn-outline-secondary w-100 text-start"><i class="bi bi-envelope-arrow-up me-2"></i>Send a password recovery code to my email (OTP, 5-minute expiry)</button>
                    </form>
                    <form method="POST" action="{{ route('account.logout-others') }}">
                        @csrf
                        <button class="btn btn-outline-danger w-100 text-start"><i class="bi bi-box-arrow-right me-2"></i>Log out from all other active sessions &amp; mobile devices</button>
                    </form>
                    <div class="small text-secondary">Changing or resetting your password automatically signs out every other session. Current password is never shown to anyone, including Super Admins.</div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-soft h-100">
                <div class="card-header"><i class="bi bi-clock-history me-1"></i>Recent account activity</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Action</th><th>Details</th><th>When</th></tr></thead>
                        <tbody>
                        @forelse ($recentActivity as $log)
                            <tr>
                                <td class="small"><code>{{ $log->action }}</code></td>
                                <td class="small">{{ $log->description }}</td>
                                <td class="small text-secondary text-nowrap">{{ $log->created_at ? $log->created_at->format('M d, H:i') : '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-secondary small p-3">No recent activity recorded.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-soft h-100">
                <div class="card-header"><i class="bi bi-journal-text me-1"></i>Account security history</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Action</th><th>Status change</th><th>Reason</th><th>When</th></tr></thead>
                        <tbody>
                        @forelse ($managementHistory as $entry)
                            <tr>
                                <td class="small text-nowrap">{{ ucfirst(str_replace('_', ' ', $entry->action)) }}</td>
                                <td class="small">{{ $entry->previous_status ?: '—' }} → {{ $entry->new_status ?: '—' }}</td>
                                <td class="small">{{ $entry->reason ?: '—' }}</td>
                                <td class="small text-secondary text-nowrap">{{ $entry->created_at ? $entry->created_at->format('M d, H:i') : '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-secondary small p-3">No security events yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
