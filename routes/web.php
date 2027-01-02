<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Business as Biz;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PublicSite as Site;
use App\Http\Controllers\SuperAdmin as SA;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public business slug pattern (reserved first segments are excluded)
|--------------------------------------------------------------------------
*/
Route::pattern('business', '(?!(?:cron|admin|demo|download)$|super-admin$|login$|logout$|forgot-password$|reset-password$|account$|notifications$|email$|api$|vendor$|storage$|uploads$)[a-z0-9][a-z0-9-]*');

Route::get('/', [Site\SiteController::class, 'landing'])->name('home');

// Friendly alias: /home sends guests to the landing page and signed-in users to their dashboard.
Route::get('/home', function () {
    $user = \Illuminate\Support\Facades\Auth::user();

    if ($user) {
        return redirect()->route($user->isSuperAdmin() ? 'superadmin.dashboard' : 'admin.dashboard');
    }

    return redirect('/');
});

/* Public Android app download (the built APK shipped in public/downloads). */
Route::get('download/android', function () {
    $file = public_path('downloads/mbsmp-android.apk');
    abort_unless(is_file($file), 404);
    return response()->download($file, 'mbsmp-android.apk', ['Content-Type' => 'application/vnd.android.package-archive']);
})->name('download.android');

/* Shared-hosting cron fallback: GET /cron/run?token=<CRON_TOKEN> (disabled when CRON_TOKEN is empty). */
Route::get('cron/run', [CronController::class, 'run'])->name('cron.run');

/* ------------------------------- Authentication ------------------------------- */
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->middleware('throttle:30,1')->name('login.submit');
    Route::get('forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:6,1')->name('password.email');
    Route::get('forgot-password/verify', [ForgotPasswordController::class, 'showVerifyForm'])->name('password.verify.form');
    Route::post('forgot-password/verify', [ForgotPasswordController::class, 'verifyOtp'])->middleware('throttle:15,1')->name('password.verify');
    Route::post('forgot-password/resend', [ForgotPasswordController::class, 'resend'])->middleware('throttle:6,1')->name('password.resend');
    Route::get('reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});
Route::post('logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

/* ------------------------------- Shared account security ------------------------------- */
Route::middleware(['auth', 'account.active'])->group(function () {
    Route::post('account/logout-other-sessions', [AccountController::class, 'logoutOtherSessions'])->name('account.logout-others');
    Route::post('account/recovery', [AccountController::class, 'requestRecovery'])->name('account.recovery');
});

/* ------------------------------- Language switcher ------------------------------- */
Route::get('language/{locale}', [\App\Http\Controllers\LanguageController::class, 'switch'])->name('language.switch');

/* ------------------------------- Super Admin ------------------------------- */
Route::prefix('super-admin')->name('superadmin.')->middleware(['auth', 'account.active', 'role:super_admin', 'demo.guard', 'password.changed'])->group(function () {
    Route::get('/', [SA\DashboardController::class, 'index'])->name('dashboard');

    // User & account management (block/unblock/suspend/disable, secure password reset)
    Route::get('users', [SA\UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [SA\UserController::class, 'show'])->name('users.show');
    Route::post('users/{user}/block', [SA\UserController::class, 'block'])->name('users.block');
    Route::post('users/{user}/unblock', [SA\UserController::class, 'unblock'])->name('users.unblock');
    Route::post('users/{user}/disable', [SA\UserController::class, 'disable'])->name('users.disable');
    Route::post('users/{user}/restore', [SA\UserController::class, 'restore'])->name('users.restore');
    Route::post('users/{user}/send-reset', [SA\UserController::class, 'sendReset'])->name('users.send-reset');
    Route::post('users/{user}/password', [SA\UserController::class, 'changePassword'])->name('users.password');

    // Outgoing security / notification e-mail log (OTP codes etc. when MAIL_MAILER=log)
    Route::get('mail-log', [SA\MailLogController::class, 'index'])->name('mail-log.index');

    Route::resource('businesses', SA\BusinessController::class)->except(['destroy']);
    Route::post('businesses/{business}/activate', [SA\BusinessController::class, 'activate'])->name('businesses.activate');
    Route::post('businesses/{business}/suspend', [SA\BusinessController::class, 'suspend'])->name('businesses.suspend');
    Route::post('businesses/{business}/extend', [SA\BusinessController::class, 'extend'])->name('businesses.extend');
    Route::post('businesses/{business}/admins', [SA\BusinessController::class, 'storeAdmin'])->name('businesses.admins.store');
    Route::post('businesses/{business}/admins/{user}/toggle', [SA\BusinessController::class, 'toggleAdmin'])->name('businesses.admins.toggle');

    Route::get('subscriptions', [SA\SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('reports', [SA\ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [SA\ReportController::class, 'export'])->name('reports.export');

    Route::get('settings', [SA\SettingController::class, 'index'])->name('settings.index');
    Route::put('settings', [SA\SettingController::class, 'update'])->name('settings.update');

    Route::get('tickets', [SA\SupportTicketController::class, 'index'])->name('tickets.index');
    Route::get('tickets/{ticket}', [SA\SupportTicketController::class, 'show'])->name('tickets.show');
    Route::post('tickets/{ticket}/respond', [SA\SupportTicketController::class, 'respond'])->name('tickets.respond');

    Route::get('logs', [SA\ActivityLogController::class, 'index'])->name('logs.index');

    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('account', [AccountController::class, 'update'])->name('account.update');
    Route::get('account/password', [PasswordChangeController::class, 'edit'])->name('account.password.edit');
    Route::put('account/password', [PasswordChangeController::class, 'update'])->name('account.password.update');
    Route::put('account/password/inline', [AccountController::class, 'updatePassword'])->name('account.password');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/dropdown', [NotificationController::class, 'dropdown'])->name('notifications.dropdown');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
});

/* ------------------------------- Business Admin + Staff ------------------------------- */
Route::prefix('admin')->name('admin.')->middleware(['auth', 'account.active', 'role:business_admin,staff', 'demo.guard', 'password.changed'])->group(function () {
    Route::get('password/change', [PasswordChangeController::class, 'edit'])->name('password.edit');
    Route::put('password/change', [PasswordChangeController::class, 'update'])->name('password.update');

    Route::middleware(['business.active'])->group(function () {
        Route::get('/', [Biz\DashboardController::class, 'index'])->name('dashboard');

        // Notifications
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/dropdown', [NotificationController::class, 'dropdown'])->name('notifications.dropdown');
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

        // Account
        Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
        Route::put('account', [AccountController::class, 'update'])->name('account.update');
        Route::put('account/password', [AccountController::class, 'updatePassword'])->name('account.password');

        // Support tickets (any business user)
        Route::get('tickets', [Biz\TicketController::class, 'index'])->name('tickets.index');
        Route::post('tickets', [Biz\TicketController::class, 'store'])->name('tickets.store');
        Route::get('tickets/{ticket}', [Biz\TicketController::class, 'show'])->name('tickets.show');

        // Settings & branding
        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('settings', [Biz\SettingController::class, 'index'])->name('settings.index');
            Route::put('settings', [Biz\SettingController::class, 'update'])->name('settings.update');
        });
        Route::middleware('permission:branding.manage')->group(function () {
            Route::get('branding', [Biz\BrandingController::class, 'edit'])->name('branding.edit');
            Route::put('branding', [Biz\BrandingController::class, 'update'])->name('branding.update');
            Route::get('branding/preview', [Biz\BrandingController::class, 'preview'])->name('branding.preview');
            Route::delete('branding/draft', [Biz\BrandingController::class, 'discardDraft'])->name('branding.discard');
        });

        // Categories
        Route::middleware('permission:categories.manage')->group(function () {
            Route::post('categories/reorder', [Biz\CategoryController::class, 'reorder'])->name('categories.reorder');
            Route::get('categories', [Biz\CategoryController::class, 'index'])->name('categories.index');
            Route::post('categories', [Biz\CategoryController::class, 'store'])->name('categories.store');
            Route::put('categories/{category}', [Biz\CategoryController::class, 'update'])->name('categories.update');
            Route::delete('categories/{category}', [Biz\CategoryController::class, 'destroy'])->name('categories.destroy');
            Route::post('categories/{category}/toggle', [Biz\CategoryController::class, 'toggle'])->name('categories.toggle');
        });

        // Services
        Route::middleware('permission:services.manage')->group(function () {
            Route::get('services', [Biz\ServiceController::class, 'index'])->name('services.index');
            Route::get('services/create', [Biz\ServiceController::class, 'create'])->name('services.create');
            Route::post('services', [Biz\ServiceController::class, 'store'])->name('services.store');
            Route::get('services/{service}/edit', [Biz\ServiceController::class, 'edit'])->name('services.edit');
            Route::put('services/{service}', [Biz\ServiceController::class, 'update'])->name('services.update');
            Route::delete('services/{service}', [Biz\ServiceController::class, 'destroy'])->name('services.destroy');
        });

        // Forms & Form Builder
        Route::middleware('permission:forms.manage')->prefix('forms')->name('forms.')->group(function () {
            Route::get('/', [Biz\FormController::class, 'index'])->name('index');
            Route::get('create', [Biz\FormController::class, 'create'])->name('create');
            Route::post('/', [Biz\FormController::class, 'store'])->name('store');
            Route::get('templates', [Biz\FormTemplateController::class, 'index'])->name('templates.index');
            Route::post('templates/{template}/use', [Biz\FormTemplateController::class, 'createFromTemplate'])->name('templates.use');
            Route::delete('templates/{template}', [Biz\FormTemplateController::class, 'destroy'])->name('templates.destroy');
            Route::get('{form}/builder', [Biz\FormController::class, 'builder'])->name('builder');
            Route::get('{form}/builder-data', [Biz\FormController::class, 'builderData'])->name('builder.data');
            Route::put('{form}/schema', [Biz\FormController::class, 'saveSchema'])->name('schema.save');
            Route::get('{form}/preview', [Biz\FormController::class, 'preview'])->name('preview');
            Route::post('{form}/publish', [Biz\FormController::class, 'publish'])->name('publish');
            Route::post('{form}/unpublish', [Biz\FormController::class, 'unpublish'])->name('unpublish');
            Route::post('{form}/duplicate', [Biz\FormController::class, 'duplicate'])->name('duplicate');
            Route::post('{form}/templates', [Biz\FormTemplateController::class, 'store'])->name('templates.store');
            Route::put('{form}', [Biz\FormController::class, 'update'])->name('update');
            Route::delete('{form}', [Biz\FormController::class, 'destroy'])->name('destroy');
        });

        // Staff
        Route::middleware('permission:staff.manage')->group(function () {
            Route::get('staff', [Biz\StaffController::class, 'index'])->name('staff.index');
            Route::get('staff/create', [Biz\StaffController::class, 'create'])->name('staff.create');
            Route::post('staff', [Biz\StaffController::class, 'store'])->name('staff.store');
            Route::get('staff/{staff}/edit', [Biz\StaffController::class, 'edit'])->name('staff.edit');
            Route::put('staff/{staff}', [Biz\StaffController::class, 'update'])->name('staff.update');
            Route::delete('staff/{staff}', [Biz\StaffController::class, 'destroy'])->name('staff.destroy');
        });

        // Roles & permissions
        Route::middleware('permission:roles.manage')->group(function () {
            Route::get('roles', [Biz\RoleController::class, 'index'])->name('roles.index');
            Route::get('roles/create', [Biz\RoleController::class, 'create'])->name('roles.create');
            Route::post('roles', [Biz\RoleController::class, 'store'])->name('roles.store');
            Route::get('roles/{role}/edit', [Biz\RoleController::class, 'edit'])->name('roles.edit');
            Route::put('roles/{role}', [Biz\RoleController::class, 'update'])->name('roles.update');
            Route::delete('roles/{role}', [Biz\RoleController::class, 'destroy'])->name('roles.destroy');
        });

        // Customers
        Route::middleware('permission:customers.view')->group(function () {
            Route::get('customers', [Biz\CustomerController::class, 'index'])->name('customers.index');
            Route::get('customers/{customer}', [Biz\CustomerController::class, 'show'])->name('customers.show');
        });
        Route::middleware('permission:customers.manage')->group(function () {
            Route::put('customers/{customer}', [Biz\CustomerController::class, 'update'])->name('customers.update');
            Route::delete('customers/{customer}', [Biz\CustomerController::class, 'destroy'])->name('customers.destroy');
        });

        // Customer requests (submissions)
        Route::middleware('permission:requests.view')->group(function () {
            Route::get('submissions', [Biz\SubmissionController::class, 'index'])->name('submissions.index');
            Route::get('submissions/{submission}', [Biz\SubmissionController::class, 'show'])->name('submissions.show');
            Route::get('submissions/{submission}/attachments/{attachment}', [Biz\SubmissionController::class, 'attachment'])->name('submissions.attachment');
        });
        Route::middleware('permission:requests.process')->group(function () {
            Route::post('submissions/{submission}/status', [Biz\SubmissionController::class, 'updateStatus'])->name('submissions.status');
            Route::post('submissions/{submission}/accept', [Biz\SubmissionController::class, 'accept'])->name('submissions.accept');
            Route::post('submissions/{submission}/reject', [Biz\SubmissionController::class, 'reject'])->name('submissions.reject');
            Route::put('submissions/{submission}/job', [Biz\SubmissionController::class, 'updateJob'])->name('submissions.job.update');
            Route::post('submissions/{submission}/notes', [Biz\SubmissionController::class, 'addNote'])->name('submissions.notes');
        });
        Route::post('submissions/{submission}/assign', [Biz\SubmissionController::class, 'assign'])->middleware('permission:jobs.assign')->name('submissions.assign');

        // Jobs
        Route::middleware('permission:jobs.view')->group(function () {
            Route::get('jobs', [Biz\JobController::class, 'index'])->name('jobs.index');
            Route::get('jobs/{job}', [Biz\JobController::class, 'show'])->name('jobs.show');
        });
        Route::middleware('permission:jobs.process')->group(function () {
            Route::post('jobs/{job}/status', [Biz\JobController::class, 'updateStatus'])->name('jobs.status');
            Route::post('jobs/{job}/notes', [Biz\JobController::class, 'addNote'])->name('jobs.notes');
            Route::post('jobs/{job}/authorize-delivery', [Biz\JobController::class, 'authorizeDelivery'])->name('jobs.authorize-delivery');
            Route::post('jobs/{job}/delivered', [Biz\JobController::class, 'markDelivered'])->name('jobs.delivered');
        });
        Route::middleware('permission:files.upload')->group(function () {
            Route::post('jobs/{job}/upload', [Biz\JobController::class, 'uploadCompleted'])->name('jobs.upload');
            Route::delete('jobs/{job}/attachments/{attachment}', [Biz\JobController::class, 'deleteAttachment'])->name('jobs.attachments.destroy');
        });

        // Payments
        Route::middleware('permission:payments.view')->group(function () {
            Route::get('payments', [Biz\PaymentController::class, 'index'])->name('payments.index');
        });
        Route::middleware('permission:payments.record')->group(function () {
            Route::get('payments/create', [Biz\PaymentController::class, 'create'])->name('payments.create');
            Route::post('payments', [Biz\PaymentController::class, 'store'])->name('payments.store');
            Route::get('payments/{payment}/edit', [Biz\PaymentController::class, 'edit'])->name('payments.edit');
            Route::put('payments/{payment}', [Biz\PaymentController::class, 'update'])->name('payments.update');
            Route::post('payments/{payment}/failed', [Biz\PaymentController::class, 'markFailed'])->name('payments.failed');
            Route::delete('payments/{payment}', [Biz\PaymentController::class, 'destroy'])->name('payments.destroy');
        });
        Route::middleware('permission:payments.confirm')->group(function () {
            Route::post('payments/{payment}/confirm', [Biz\PaymentController::class, 'confirm'])->name('payments.confirm');
            Route::post('payments/{payment}/refund', [Biz\PaymentController::class, 'refund'])->name('payments.refund');
        });

        // Expenses, income, stock purchases, cashbook & financial reports
        Route::middleware('permission:finance.view')->group(function () {
            Route::get('expenses', [Biz\ExpenseController::class, 'index'])->name('expenses.index');
            Route::get('finance', [Biz\FinanceController::class, 'index'])->name('finance.index');
            Route::get('finance/income', [Biz\IncomeController::class, 'index'])->name('income.index');
            Route::get('finance/purchases', [Biz\StockPurchaseController::class, 'index'])->name('purchases.index');
            Route::get('finance/cashbook', [Biz\CashbookController::class, 'index'])->name('cashbook.index');
            Route::get('finance/expenses/{expense}/attachment', [Biz\FinanceAttachmentController::class, 'expense'])->name('expenses.attachment');
            Route::get('finance/purchases/{purchase}/receipt', [Biz\FinanceAttachmentController::class, 'purchase'])->name('purchases.receipt');
        });
        Route::middleware('permission:finance.manage')->group(function () {
            Route::get('expenses/create', [Biz\ExpenseController::class, 'create'])->name('expenses.create');
            Route::post('expenses', [Biz\ExpenseController::class, 'store'])->name('expenses.store');
            Route::get('expenses/{expense}/edit', [Biz\ExpenseController::class, 'edit'])->name('expenses.edit');
            Route::put('expenses/{expense}', [Biz\ExpenseController::class, 'update'])->name('expenses.update');
            Route::delete('expenses/{expense}', [Biz\ExpenseController::class, 'destroy'])->name('expenses.destroy');
            Route::post('expense-categories', [Biz\ExpenseCategoryController::class, 'store'])->name('expense-categories.store');
            Route::post('expense-categories/defaults', [Biz\ExpenseCategoryController::class, 'seedDefaults'])->name('expense-categories.defaults');
            Route::put('expense-categories/{expenseCategory}', [Biz\ExpenseCategoryController::class, 'update'])->name('expense-categories.update');
            Route::delete('expense-categories/{expenseCategory}', [Biz\ExpenseCategoryController::class, 'destroy'])->name('expense-categories.destroy');
        });
        Route::middleware('permission:finance.income.record')->group(function () {
            Route::get('finance/income/create', [Biz\IncomeController::class, 'create'])->name('income.create');
            Route::post('finance/income', [Biz\IncomeController::class, 'store'])->name('income.store');
        });
        Route::middleware('permission:finance.income.manage')->group(function () {
            Route::get('finance/income/{income}/edit', [Biz\IncomeController::class, 'edit'])->name('income.edit');
            Route::put('finance/income/{income}', [Biz\IncomeController::class, 'update'])->name('income.update');
        });
        Route::middleware('permission:finance.purchases.manage')->group(function () {
            Route::get('finance/purchases/create', [Biz\StockPurchaseController::class, 'create'])->name('purchases.create');
            Route::post('finance/purchases', [Biz\StockPurchaseController::class, 'store'])->name('purchases.store');
            Route::get('finance/purchases/{purchase}/edit', [Biz\StockPurchaseController::class, 'edit'])->name('purchases.edit');
            Route::put('finance/purchases/{purchase}', [Biz\StockPurchaseController::class, 'update'])->name('purchases.update');
        });
        Route::middleware('permission:finance.approve')->group(function () {
            Route::post('finance/income/{income}/reverse', [Biz\IncomeController::class, 'reverse'])->name('income.reverse');
            Route::post('finance/expenses/{expense}/reverse', [Biz\ExpenseController::class, 'reverse'])->name('expenses.reverse');
            Route::post('finance/purchases/{purchase}/reverse', [Biz\StockPurchaseController::class, 'reverse'])->name('purchases.reverse');
            Route::post('finance/cashbook/opening', [Biz\CashbookController::class, 'storeOpening'])->name('cashbook.opening');
        });
        Route::middleware('permission:finance.reports.view')->group(function () {
            Route::get('finance/reports', [Biz\FinanceReportController::class, 'index'])->name('finance-reports.index');
            Route::get('finance/reports/export', [Biz\FinanceReportController::class, 'export'])->name('finance-reports.export');
        });

        // Reports & activity logs
        Route::middleware('permission:reports.view')->group(function () {
            Route::get('reports', [Biz\ReportController::class, 'index'])->name('reports.index');
            Route::get('reports/export', [Biz\ReportController::class, 'export'])->name('reports.export');
        });
        Route::middleware('permission:logs.view')->group(function () {
            Route::get('logs', [Biz\LogController::class, 'index'])->name('logs.index');
        });
    });
});

/* ------------------------------- Public Business Websites ------------------------------- */
Route::prefix('{business}')->name('site.')->group(function () {
    Route::get('/', [Site\SiteController::class, 'home'])->name('home');
    Route::get('about', [Site\SiteController::class, 'about'])->name('about');
    Route::get('services', [Site\SiteController::class, 'services'])->name('services');
    Route::get('categories', [Site\SiteController::class, 'categories'])->name('categories');
    Route::get('category/{categorySlug}', [Site\SiteController::class, 'category'])->name('category');
    Route::get('service/{serviceSlug}', [Site\SiteController::class, 'service'])->name('service');
    Route::get('contact', [Site\SiteController::class, 'contact'])->name('contact');

    Route::get('track', [Site\TrackController::class, 'showForm'])->name('track');
    Route::post('track', [Site\TrackController::class, 'track'])->middleware('throttle:20,1')->name('track.submit');
    Route::get('track/{reference}', [Site\TrackController::class, 'result'])->name('track.result');
    Route::get('track/{reference}/download/{attachmentId}', [Site\TrackController::class, 'download'])->name('track.download');

    Route::get('request/{formSlug}', [Site\PublicFormController::class, 'show'])->name('form.show');
    Route::post('request/{formSlug}', [Site\PublicFormController::class, 'submit'])->middleware('throttle:20,1')->name('form.submit');
    Route::get('request/{formSlug}/success/{reference}', [Site\PublicFormController::class, 'success'])->name('form.success');
});
