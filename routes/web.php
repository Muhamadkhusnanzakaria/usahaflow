<?php

use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataExportController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InvitationAcceptanceController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoicePaymentController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\PlatformInvoiceController;
use App\Http\Controllers\Platform\SubscriptionRequestController as PlatformSubscriptionRequestController;
use App\Http\Controllers\Platform\WorkspaceController as PlatformWorkspaceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicClientPortalController;
use App\Http\Controllers\PublicInvoiceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WorkspaceInvitationController;
use App\Http\Controllers\WorkspaceMemberController;
use App\Http\Controllers\WorkspaceSettingsController;
use App\Http\Controllers\WorkspaceSwitchController;
use Illuminate\Support\Facades\Route;

Route::view('/privasi', 'pages.privacy')->name('privacy');
Route::view('/syarat-ketentuan', 'pages.terms')->name('terms');
Route::view('/kebijakan-pengembalian', 'pages.refund')->name('refund');

Route::get('/undangan/{token}', [InvitationAcceptanceController::class, 'show'])
    ->name('invitations.show');

Route::get('/health', HealthController::class)
    ->middleware('throttle:60,1')
    ->name('health');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/invoice/{token}', [PublicInvoiceController::class, 'show'])
        ->name('invoices.public.show');
    Route::get('/invoice/{token}/pdf', [PublicInvoiceController::class, 'pdf'])
        ->name('invoices.public.pdf');
    Route::get('/portal/{token}', [PublicClientPortalController::class, 'show'])
        ->name('portal.public.show');
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('register.store');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])
        ->name('two-factor.login');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('two-factor.login.store');
    Route::post('/two-factor-challenge/cancel', [TwoFactorChallengeController::class, 'cancel'])
        ->name('two-factor.cancel');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/undangan/{token}', [InvitationAcceptanceController::class, 'accept'])
        ->name('invitations.accept');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', 'verified', 'workspace'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export/csv', [ReportExportController::class, 'csv'])
        ->middleware('throttle:10,1')
        ->name('reports.export.csv');
    Route::get('reports/export/pdf', [ReportExportController::class, 'pdf'])
        ->middleware('throttle:10,1')
        ->name('reports.export.pdf');

    Route::get('/design', fn () => view('pages.design-system'))->name('design-system');

    Route::get('clients/import', [ClientController::class, 'importForm'])
        ->name('clients.import.create');
    Route::post('clients/import', [ClientController::class, 'import'])
        ->middleware('throttle:5,1')
        ->name('clients.import.store');
    Route::get('clients/import/template', [ClientController::class, 'importTemplate'])
        ->name('clients.import.template');

    Route::resource('clients', ClientController::class);

    Route::post('clients/{client}/archive', [ClientController::class, 'archive'])
        ->name('clients.archive');
    Route::post('clients/{client}/restore', [ClientController::class, 'restore'])
        ->name('clients.restore');
    Route::post('clients/{client}/portal', [ClientController::class, 'enablePortal'])
        ->name('clients.portal.enable');
    Route::post('clients/{client}/portal/rotate', [ClientController::class, 'rotatePortal'])
        ->name('clients.portal.rotate');

    Route::get('projects/import', [ProjectController::class, 'importForm'])
        ->name('projects.import.create');
    Route::post('projects/import', [ProjectController::class, 'import'])
        ->middleware('throttle:5,1')
        ->name('projects.import.store');
    Route::get('projects/import/template', [ProjectController::class, 'importTemplate'])
        ->name('projects.import.template');

    Route::resource('projects', ProjectController::class);

    Route::get('projects/{project}/tasks/create', [TaskController::class, 'create'])
        ->name('projects.tasks.create');
    Route::post('projects/{project}/tasks', [TaskController::class, 'store'])
        ->name('projects.tasks.store');

    Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::patch('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::resource('products', ProductController::class);
    Route::post('products/{product}/stock', [ProductController::class, 'stock'])
        ->middleware('throttle:30,1')
        ->name('products.stock.store');

    Route::resource('expenses', ExpenseController::class);

    Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('sales/{sale}/invoice', [SaleController::class, 'invoice'])
        ->middleware('throttle:10,1')
        ->name('sales.invoice');
    Route::post('sales/{sale}/void', [SaleController::class, 'void'])
        ->middleware('throttle:10,1')
        ->name('sales.void');

    Route::get('sales/{sale}/returns/create', [SaleReturnController::class, 'create'])
        ->name('sales.returns.create');
    Route::post('sales/{sale}/returns', [SaleReturnController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('sales.returns.store');
    Route::get('sales/{sale}/returns/{saleReturn}', [SaleReturnController::class, 'show'])
        ->name('sales.returns.show');

    Route::get('invoices/import', [InvoiceController::class, 'importForm'])
        ->name('invoices.import.create');
    Route::post('invoices/import', [InvoiceController::class, 'import'])
        ->middleware('throttle:5,1')
        ->name('invoices.import.store');
    Route::get('invoices/import/template', [InvoiceController::class, 'importTemplate'])
        ->name('invoices.import.template');

    Route::resource('invoices', InvoiceController::class);
    Route::post('invoices/{invoice}/issue', [InvoiceController::class, 'issue'])->name('invoices.issue');
    Route::post('invoices/{invoice}/send', [InvoiceController::class, 'send'])
        ->middleware('throttle:10,1')
        ->name('invoices.send');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');

    Route::post('invoices/{invoice}/payments', [InvoicePaymentController::class, 'store'])
        ->name('invoices.payments.store');
    Route::delete('payments/{payment}', [InvoicePaymentController::class, 'destroy'])
        ->name('payments.destroy');

    Route::post('/workspaces/{workspace}/switch', WorkspaceSwitchController::class)
        ->name('workspaces.switch');

    Route::get('/billing', [BillingController::class, 'show'])->name('billing.show');
    Route::post('/billing/request', [BillingController::class, 'requestUpgrade'])->name('billing.request');

    Route::get('/settings', [WorkspaceSettingsController::class, 'show'])->name('settings.show');
    Route::patch('/settings', [WorkspaceSettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/ownership', [WorkspaceSettingsController::class, 'transferOwnership'])
        ->middleware('throttle:6,1')
        ->name('settings.ownership.transfer');

    Route::get('/account/security', [AccountSecurityController::class, 'show'])
        ->name('account.security.show');
    Route::post('/account/security/enable', [AccountSecurityController::class, 'enable'])
        ->name('account.security.enable');
    Route::post('/account/security/confirm', [AccountSecurityController::class, 'confirm'])
        ->middleware('throttle:10,1')
        ->name('account.security.confirm');
    Route::post('/account/security/cancel', [AccountSecurityController::class, 'cancel'])
        ->name('account.security.cancel');
    Route::post('/account/security/recovery-codes', [AccountSecurityController::class, 'regenerateRecoveryCodes'])
        ->middleware('throttle:6,1')
        ->name('account.security.recovery-codes');
    Route::delete('/account/security', [AccountSecurityController::class, 'disable'])
        ->middleware('throttle:6,1')
        ->name('account.security.disable');

    Route::get('exports/clients', [DataExportController::class, 'clients'])
        ->middleware('throttle:10,1')
        ->name('exports.clients');
    Route::get('exports/projects', [DataExportController::class, 'projects'])
        ->middleware('throttle:10,1')
        ->name('exports.projects');
    Route::get('exports/invoices', [DataExportController::class, 'invoices'])
        ->middleware('throttle:10,1')
        ->name('exports.invoices');

    Route::post('/settings/invitations', [WorkspaceInvitationController::class, 'store'])
        ->name('settings.invitations.store');
    Route::delete('/settings/invitations/{invitation}', [WorkspaceInvitationController::class, 'destroy'])
        ->name('settings.invitations.destroy');

    Route::patch('/settings/members/{member}', [WorkspaceMemberController::class, 'update'])
        ->name('settings.members.update');
    Route::delete('/settings/members/{member}', [WorkspaceMemberController::class, 'destroy'])
        ->name('settings.members.destroy');
});

Route::middleware(['auth', 'verified', 'workspace', 'platform'])
    ->prefix('platform')
    ->name('platform.')
    ->group(function () {
        Route::get('/', PlatformDashboardController::class)->name('dashboard');

        Route::get('workspaces', [PlatformWorkspaceController::class, 'index'])
            ->name('workspaces.index');
        Route::get('workspaces/{workspace}', [PlatformWorkspaceController::class, 'show'])
            ->name('workspaces.show');
        Route::patch('workspaces/{workspace}/subscription', [PlatformWorkspaceController::class, 'updateSubscription'])
            ->name('workspaces.subscription.update');

        Route::get('invoices', [PlatformInvoiceController::class, 'index'])
            ->name('invoices.index');
        Route::post('workspaces/{workspace}/invoices', [PlatformInvoiceController::class, 'store'])
            ->name('workspaces.invoices.store');
        Route::post('invoices/{invoice}/paid', [PlatformInvoiceController::class, 'markPaid'])
            ->name('invoices.paid');
        Route::post('invoices/{invoice}/void', [PlatformInvoiceController::class, 'void'])
            ->name('invoices.void');

        Route::get('requests', [PlatformSubscriptionRequestController::class, 'index'])
            ->name('requests.index');
        Route::post('requests/{subscriptionRequest}/approve', [PlatformSubscriptionRequestController::class, 'approve'])
            ->name('requests.approve');
        Route::post('requests/{subscriptionRequest}/reject', [PlatformSubscriptionRequestController::class, 'reject'])
            ->name('requests.reject');
    });
