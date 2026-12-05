<?php

declare(strict_types=1);

use App\Livewire\Admin\AiDashboard;
use App\Livewire\Admin\PartnerManager;
use App\Livewire\Alert\MissingPersonAlertManager;
use App\Livewire\Coordinator\OutcomeVerifier;
use App\Livewire\Coordinator\RequestQueue;
use App\Livewire\Facility\BookingManager;
use App\Livewire\Facility\CongestionButton;
use App\Livewire\Facility\Dashboard;
use App\Livewire\Facility\FacilityList;
use App\Livewire\Facility\FacilityProfileEditor;
use App\Livewire\Facility\FacilityStaffManager;
use App\Livewire\Facility\PatientList;
use App\Livewire\Facility\PaymentPage;
use App\Livewire\Facility\RegistrationWizard;
use App\Livewire\Platform\PlatformDashboard;
use App\Livewire\Platform\TenantManager;
use App\Livewire\Referral\ReferralManager;
use App\Livewire\Tenant\TenantDashboard;
use App\Livewire\Tenant\TenantUserManager;
use App\Livewire\Verification\FacilityReviewDetail;
use App\Livewire\Verification\FacilityReviewQueue;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {

    // Authenticated tenant routes
    Route::middleware(['auth', '2fa'])->group(function () {

        // Platform Owner & Super Admin
        Route::middleware(['auth', '2fa', 'role:platform-owner,super-admin'])
            ->prefix('platform')
            ->name('platform.')
            ->group(function () {
                // Dashboard
                Route::get('/dashboard', PlatformDashboard::class)->name('dashboard');

                // Tenant Management (create, list, manage tenants)
                Route::get('/tenants', TenantUserManager::class)->name('tenants');
                Route::get('/tenants/create', TenantManager::class)->name('tenants.create');
                Route::get('/api-keys', \App\Livewire\Admin\ApiKeyManager::class)->name('api-keys');
            });
        Route::middleware('role:platform-owner,super-admin')
            ->prefix('admin')
            ->name('admin.')
            ->group(function () {
                Route::get('/referral-analytics', \App\Livewire\Admin\ReferralAnalytics::class)->name('referral-analytics');
                Route::get('/capacity-dashboard', \App\Livewire\Admin\CapacityDashboard::class)->name('capacity-dashboard');
                Route::get('/surge-alerts', \App\Livewire\Admin\SurgeAlertsDashboard::class)->name('surge-alerts');
                Route::get('/helpline-notifications', \App\Livewire\Admin\HelplineNotificationsDashboard::class)->name('helpline-notifications');
                Route::get('/ai-dashboard', AiDashboard::class)->name('ai.dashboard');
                Route::get('/partners', PartnerManager::class)->name('partners');
                Route::get('/model-evaluation', \App\Livewire\Admin\ModelEvaluation::class)->name('model-evaluation');
                Route::get('/regional-insights', \App\Livewire\Admin\RegionalInsights::class)->name('regional-insights');
                Route::get('/referral-analytics', \App\Livewire\Admin\ReferralAnalytics::class)->name('referral-analytics');
                Route::get('/capacity-dashboard', \App\Livewire\Admin\CapacityDashboard::class)->name('capacity-dashboard');
                Route::get('/incident-command', \App\Livewire\Admin\IncidentCommand::class)->name('incident-command');
                Route::get('/audit-logs', \App\Livewire\Admin\AuditDashboard::class)->name('audit-logs');
                Route::get('/training-data', \App\Livewire\Admin\TrainingDataGovernance::class)->name('training-data');
                Route::get('/billing', \App\Livewire\Admin\BillingDashboard::class)->name('billing');
                Route::get('/county-leaderboard', \App\Livewire\Admin\CountyLeaderboard::class)->name('county-leaderboard');
                Route::get('/notifications', \App\Livewire\Admin\NotificationCenter::class)->name('notifications');
                Route::get('/early-warnings', \App\Livewire\Admin\EarlyWarningsDashboard::class)->name('early-warnings');
                Route::get('/data-export', \App\Livewire\Admin\DataExport::class)->name('data-export');
                Route::get('/system-health', \App\Livewire\Admin\SystemHealth::class)->name('system-health');
                Route::get('/backups', \App\Livewire\Admin\BackupDashboard::class)->name('backups');
                Route::get('/incident-timeline', \App\Livewire\Admin\IncidentTimeline::class)->name('incident-timeline');
                Route::get('/webhooks', \App\Livewire\Admin\WebhookManager::class)->name('webhooks');
                Route::get('/facility-rankings', \App\Livewire\Admin\FacilityRankings::class)->name('facility-rankings');
            });

        // Verification Partner
        Route::middleware(['role:coordinator,platform-owner,super-admin,tenant-admin'])
            ->prefix('coordinator')
            ->name('coordinator.')
            ->group(function () {
                Route::get('/dashboard', RequestQueue::class)->name('dashboard');
                Route::get('/verify-outcomes', OutcomeVerifier::class)->name('verify-outcomes');
                Route::get('/escalations', \App\Livewire\Coordinator\EscalationDashboard::class)->name('escalations');
                Route::get('/dispatch-center', \App\Livewire\Coordinator\DispatchCenter::class)->name('dispatch-center');
                Route::get('/sessions', \App\Livewire\Coordinator\SessionVault::class)->name('sessions');
            });

        // Tenant Admin routes
        Route::middleware('role:tenant-admin,platform-owner,super-admin')
            ->prefix('tenant')
            ->name('tenant.')
            ->group(function () {
                // Route::get('/dashboard', TenantDashboard::class)->name('dashboard');
                Route::get('/dashboard', \App\Livewire\Tenant\TenantOverview::class)->name('dashboard');
                Route::get('/facilities', FacilityList::class)->name('facilities');
                Route::get('/users', TenantUserManager::class)->name('users');
                Route::get('/facilities/register', RegistrationWizard::class)
                    ->name('facilities.register');

                Route::get('/live', \App\Livewire\Tenant\RealtimeDashboard::class)->name('live');
            });

        // Facility Admin & Staff routes
        Route::middleware('role:facility-admin,facility-staff,tenant-admin,platform-owner,super-admin')
            ->prefix('facility')
            ->name('facility.')
            ->group(function () {
                Route::get('/dashboard', Dashboard::class)->name('dashboard');

                Route::get('/live', \App\Livewire\Facility\RealtimeDashboard::class)->name('live');
                Route::get('/analytics', \App\Livewire\Facility\AnalyticsDashboard::class)->name('analytics');
                Route::middleware('role:facility-admin,tenant-admin,platform-owner,super-admin')
                    ->group(function () {
                        Route::get('/profile/edit/{facilityId}', FacilityProfileEditor::class)->name('profile.edit');
                        Route::get('/staff', FacilityStaffManager::class)->name('staff');
                    });

                Route::get('/alerts/manage', MissingPersonAlertManager::class)
                    ->name('alerts.manage');
                Route::get('/congestion', CongestionButton::class)->name('congestion');
                Route::get('/patients', PatientList::class)->name('patients');
                Route::get('/bookings', BookingManager::class)->name('bookings');
                Route::get('/referrals', ReferralManager::class)->name('referrals');
                Route::get('/payment', PaymentPage::class)->name('payment');
                Route::get('/ratings', \App\Livewire\Facility\RatingsDashboard::class)->name('ratings');
                Route::get('/inventory', \App\Livewire\Facility\InventoryManager::class)->name('inventory');
            });

        // Verification Partner routes
        Route::middleware('role:verification-partner,platform-owner,super-admin')
            ->prefix('verification')
            ->name('verification.')
            ->group(function () {
                Route::get('/queue', FacilityReviewQueue::class)->name('queue');
                Route::get('/review/{facilityId}', FacilityReviewDetail::class)->name('review');
            });

        // Coordinator routes
        Route::middleware('role:coordinator,tenant-admin,platform-owner,super-admin')
            ->group(function () {
                Route::get('/alerts/manage', MissingPersonAlertManager::class)->name('alerts.manage');
            });
    });
});
