@php
    $u = auth()->user();
    $layoutBiz = $u ? $u->business : null;
    $isSuper = $u && $u->isSuperAdmin();
    $brandColor = $layoutBiz && $layoutBiz->branding ? $layoutBiz->branding->primary_color : '#2563eb';
    $notifDropdownRoute = $isSuper ? 'superadmin.notifications.dropdown' : 'admin.notifications.dropdown';
    $locale = \App\Support\Locale::current();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('app.layout.dashboard')) — {{ $layoutBiz ? $layoutBiz->name : \App\Models\PlatformSetting::get('platform_name', 'MBSMP') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>:root { --mbsmp-primary: {{ $brandColor }}; }</style>
    @stack('styles')
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ $isSuper ? route('superadmin.dashboard') : route('admin.dashboard') }}">
            <span class="logo-badge"><i class="bi bi-buildings"></i></span>
            <span>
                {{ $isSuper ? \App\Models\PlatformSetting::get('platform_name', 'MBSMP') : \Illuminate\Support\Str::limit($layoutBiz ? $layoutBiz->name : 'Business', 22) }}
                <small>{{ $isSuper ? __('app.layout.super_console') : ($u->isBusinessAdmin() ? __('app.layout.business_admin') : __('app.layout.staff_portal')) }}</small>
            </span>
        </a>

        <nav class="py-2 flex-grow-1">
            @if ($isSuper)
                <div class="nav-section">{{ __('app.layout.platform') }}</div>
                <a class="nav-link {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}" href="{{ route('superadmin.dashboard') }}"><i class="bi bi-speedometer2"></i>{{ __('app.layout.dashboard') }}</a>
                <a class="nav-link {{ request()->routeIs('superadmin.businesses.*') ? 'active' : '' }}" href="{{ route('superadmin.businesses.index') }}"><i class="bi bi-buildings"></i>{{ __('app.layout.businesses') }}</a>
                <a class="nav-link {{ request()->routeIs('superadmin.users.*') ? 'active' : '' }}" href="{{ route('superadmin.users.index') }}"><i class="bi bi-people"></i>Users &amp; Accounts</a>
                <a class="nav-link {{ request()->routeIs('superadmin.subscriptions.*') ? 'active' : '' }}" href="{{ route('superadmin.subscriptions.index') }}"><i class="bi bi-credit-card-2-front"></i>{{ __('app.layout.subscriptions') }}</a>
                <a class="nav-link {{ request()->routeIs('superadmin.reports.*') ? 'active' : '' }}" href="{{ route('superadmin.reports.index') }}"><i class="bi bi-bar-chart-line"></i>{{ __('app.layout.reports_analytics') }}</a>
                <a class="nav-link {{ request()->routeIs('superadmin.tickets.*') ? 'active' : '' }}" href="{{ route('superadmin.tickets.index') }}"><i class="bi bi-life-preserver"></i>{{ __('app.layout.support_tickets') }}</a>
                <a class="nav-link {{ request()->routeIs('superadmin.logs.*') ? 'active' : '' }}" href="{{ route('superadmin.logs.index') }}"><i class="bi bi-clock-history"></i>{{ __('app.layout.activity_logs') }}</a>
                <div class="nav-section">{{ __('app.layout.configuration') }}</div>
                <a class="nav-link {{ request()->routeIs('superadmin.settings.*') ? 'active' : '' }}" href="{{ route('superadmin.settings.index') }}"><i class="bi bi-gear"></i>{{ __('app.layout.platform_settings') }}</a>
                <a class="nav-link {{ request()->routeIs('superadmin.demo.*') ? 'active' : '' }}" href="{{ route('superadmin.demo.index') }}"><i class="bi bi-cloud-check"></i>Demo Environment</a>
            @else
                <div class="nav-section">{{ __('app.layout.workspace') }}</div>
                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i>{{ __('app.layout.dashboard') }}</a>
                @if ($u->hasPermission('requests.view'))
                    <a class="nav-link {{ request()->routeIs('admin.submissions.*') ? 'active' : '' }}" href="{{ route('admin.submissions.index') }}"><i class="bi bi-inbox"></i>{{ __('app.layout.customer_requests') }}</a>
                @endif
                @if ($u->hasPermission('jobs.view'))
                    <a class="nav-link {{ request()->routeIs('admin.jobs.*') ? 'active' : '' }}" href="{{ route('admin.jobs.index') }}"><i class="bi bi-kanban"></i>{{ __('app.layout.jobs') }}</a>
                @endif
                @if ($u->hasPermission('customers.view'))
                    <a class="nav-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}"><i class="bi bi-people"></i>{{ __('app.layout.customers') }}</a>
                @endif
                @if ($u->hasPermission('payments.view') || $u->hasPermission('finance.view') || $u->hasPermission('finance.reports.view'))
                    <div class="nav-section">{{ __('app.layout.finance') }}</div>
                @endif
                @if ($u->hasPermission('payments.view'))
                    <a class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}" href="{{ route('admin.payments.index') }}"><i class="bi bi-cash-coin"></i>{{ __('app.layout.payments') }}</a>
                @endif
                @if ($u->hasPermission('finance.view'))
                    <a class="nav-link {{ request()->routeIs('admin.income.*') ? 'active' : '' }}" href="{{ route('admin.income.index') }}"><i class="bi bi-cash-stack"></i>{{ __('finance.nav.income') }}</a>
                    <a class="nav-link {{ request()->routeIs('admin.expenses.*') ? 'active' : '' }}" href="{{ route('admin.expenses.index') }}"><i class="bi bi-receipt"></i>{{ __('app.layout.expenses') }}</a>
                    <a class="nav-link {{ request()->routeIs('admin.purchases.*') ? 'active' : '' }}" href="{{ route('admin.purchases.index') }}"><i class="bi bi-box-seam"></i>{{ __('finance.nav.purchases') }}</a>
                    <a class="nav-link {{ request()->routeIs('admin.cashbook.*') ? 'active' : '' }}" href="{{ route('admin.cashbook.index') }}"><i class="bi bi-journal-text"></i>{{ __('finance.nav.cashbook') }}</a>
                    <a class="nav-link {{ request()->routeIs('admin.finance.*') ? 'active' : '' }}" href="{{ route('admin.finance.index') }}"><i class="bi bi-piggy-bank"></i>{{ __('app.layout.finance_pl') }}</a>
                @endif
                @if ($u->hasPermission('finance.reports.view'))
                    <a class="nav-link {{ request()->routeIs('admin.finance-reports.*') ? 'active' : '' }}" href="{{ route('admin.finance-reports.index') }}"><i class="bi bi-file-earmark-bar-graph"></i>{{ __('finance.nav.reports') }}</a>
                @endif
                @if ($u->hasPermission('reports.view'))
                    <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}"><i class="bi bi-graph-up-arrow"></i>{{ __('app.layout.reports') }}</a>
                @endif
                @if ($u->hasPermission('categories.manage') || $u->hasPermission('services.manage') || $u->hasPermission('forms.manage'))
                    <div class="nav-section">{{ __('app.layout.catalog') }}</div>
                @endif
                @if ($u->hasPermission('categories.manage'))
                    <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}"><i class="bi bi-diagram-3"></i>{{ __('app.layout.categories') }}</a>
                @endif
                @if ($u->hasPermission('services.manage'))
                    <a class="nav-link {{ request()->routeIs('admin.services.*') ? 'active' : '' }}" href="{{ route('admin.services.index') }}"><i class="bi bi-tools"></i>{{ __('app.layout.services') }}</a>
                @endif
                @if ($u->hasPermission('forms.manage'))
                    <a class="nav-link {{ request()->routeIs('admin.forms.index') || request()->routeIs('admin.forms.builder') ? 'active' : '' }}" href="{{ route('admin.forms.index') }}"><i class="bi bi-ui-checks-grid"></i>{{ __('app.layout.form_builder') }}</a>
                    <a class="nav-link {{ request()->routeIs('admin.forms.templates.*') ? 'active' : '' }}" href="{{ route('admin.forms.templates.index') }}"><i class="bi bi-file-earmark-richtext"></i>{{ __('app.layout.form_templates') }}</a>
                @endif
                @if ($u->hasPermission('staff.manage') || $u->hasPermission('roles.manage'))
                    <div class="nav-section">{{ __('app.layout.team') }}</div>
                @endif
                @if ($u->hasPermission('staff.manage'))
                    <a class="nav-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}" href="{{ route('admin.staff.index') }}"><i class="bi bi-person-badge"></i>{{ __('app.layout.staff') }}</a>
                @endif
                @if ($u->hasPermission('roles.manage'))
                    <a class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}"><i class="bi bi-shield-lock"></i>{{ __('app.layout.roles') }}</a>
                @endif
                <div class="nav-section">{{ __('app.layout.business') }}</div>
                @if ($u->hasPermission('branding.manage'))
                    <a class="nav-link {{ request()->routeIs('admin.branding.*') ? 'active' : '' }}" href="{{ route('admin.branding.edit') }}"><i class="bi bi-palette"></i>{{ __('app.layout.branding') }}</a>
                @endif
                @if ($u->hasPermission('settings.manage'))
                    <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}"><i class="bi bi-gear"></i>{{ __('app.layout.business_settings') }}</a>
                @endif
                @if ($u->hasPermission('logs.view'))
                    <a class="nav-link {{ request()->routeIs('admin.logs.*') ? 'active' : '' }}" href="{{ route('admin.logs.index') }}"><i class="bi bi-clock-history"></i>{{ __('app.layout.activity_logs') }}</a>
                @endif
                <a class="nav-link {{ request()->routeIs('admin.tickets.*') ? 'active' : '' }}" href="{{ route('admin.tickets.index') }}"><i class="bi bi-life-preserver"></i>{{ __('app.layout.support') }}</a>
            @endif
        </nav>
        <div class="sidebar-footer">
            @if ($layoutBiz)
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span>{{ __('app.layout.subscription') }}</span>
                    <span class="badge {{ $layoutBiz->status === 'active' ? 'bg-success' : 'bg-danger' }}">{{ __('app.layout.status_' . $layoutBiz->status) }}</span>
                </div>
                <div>{{ __('app.layout.expires') }} {{ $layoutBiz->subscription_expires_at ? $layoutBiz->subscription_expires_at->format('M d, Y') : '—' }}</div>
                <a class="text-decoration-none text-info small" href="{{ url('/' . $layoutBiz->slug) }}" target="_blank"><i class="bi bi-box-arrow-up-right me-1"></i>{{ __('app.layout.public_website') }}</a>
            @else
                <div>{{ __('app.layout.platform_footer') }}</div>
            @endif
        </div>
    </aside>
    <div class="sidebar-backdrop"></div>

    <div class="app-main">
        @include('partials.demo-banner')
        <header class="topbar no-print">
            <button class="btn btn-light d-lg-none" type="button" data-sidebar-toggle><i class="bi bi-list fs-5"></i></button>
            <div class="me-auto">
                <div class="page-heading">@yield('title', __('app.layout.dashboard'))</div>
                @hasSection('subtitle')<div class="page-sub">@yield('subtitle')</div>@endif
            </div>
            @if ($u->isDemo() || \App\Services\DemoService::enabled())
                <span class="badge bg-warning text-dark me-2" title="Public demo environment">DEMO MODE</span>
            @endif
            @include('partials.language-switcher', ['class' => 'me-1'])
            <button class="btn btn-light" type="button" data-theme-toggle title="{{ __('app.layout.toggle_dark') }}"><i class="bi bi-moon-stars" data-theme-icon></i></button>
            <div class="dropdown" id="notifDropdown" data-url="{{ route($notifDropdownRoute) }}">
                <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" title="{{ __('app.layout.notifications') }}">
                    <i class="bi bi-bell"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ $unreadNotificationsCount ? '' : 'd-none' }}" data-notif-badge>{{ $unreadNotificationsCount }}</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end dropdown-notifications">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                        <strong class="small">{{ __('app.layout.notifications') }}</strong>
                        <form method="POST" action="{{ route($isSuper ? 'superadmin.notifications.read-all' : 'admin.notifications.read-all') }}" class="m-0">
                            @csrf
                            <button class="btn btn-link btn-sm p-0 text-decoration-none">{{ __('app.layout.mark_all_read') }}</button>
                        </form>
                    </div>
                    <div id="notifList"><div class="p-3 text-center text-secondary small">{{ __('app.layout.loading') }}</div></div>
                    <a class="dropdown-item text-center small border-top py-2" href="{{ route($isSuper ? 'superadmin.notifications.index' : 'admin.notifications.index') }}">{{ __('app.layout.view_all_notifications') }}</a>
                </div>
            </div>
            <div class="dropdown">
                <button class="btn btn-light d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar-circle">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                    <span class="d-none d-md-inline text-start lh-sm">
                        <span class="d-block small fw-semibold">{{ $u->name }}</span>
                        <span class="d-block" style="font-size:.7rem">{{ __('app.roles.' . $u->role) }}</span>
                    </span>
                    <i class="bi bi-chevron-down small"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route($isSuper ? 'superadmin.account.edit' : 'admin.account.edit') }}"><i class="bi bi-person me-2"></i>{{ __('app.layout.my_account') }}</a></li>
                    <li><a class="dropdown-item" href="{{ route($isSuper ? 'superadmin.account.password.edit' : 'admin.password.edit') }}"><i class="bi bi-key me-2"></i>{{ __('app.layout.change_password') }}</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('app.layout.sign_out') }}</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="content-wrap">
            <div class="no-print">@include('partials.flash')</div>
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
