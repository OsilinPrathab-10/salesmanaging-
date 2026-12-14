<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LeadController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';

// Admin Routes (Protected - Role & Permission Based)
Route::prefix('admin')->name('admin.')->middleware(['auth'])->group(function () {

    // Dashboard (Accessible to all authenticated users with base access)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->name('dashboard.stats');
    Route::get('/dashboard/lead-inflow-trend', [DashboardController::class, 'leadInflowTrend'])->name('dashboard.lead-inflow-trend');
    Route::get('/dashboard/lead-source-distribution', [DashboardController::class, 'leadSourceDistribution'])->name('dashboard.lead-source-distribution');
    Route::get('/dashboard/conversion-funnel', [DashboardController::class, 'conversionFunnel'])->name('dashboard.conversion-funnel');
    Route::get('/dashboard/recent-leads', [DashboardController::class, 'recentLeads'])->name('dashboard.recent-leads');
    Route::get('/dashboard/recent-activities', [DashboardController::class, 'recentActivities'])->name('dashboard.recent-activities');
    Route::get('/dashboard/top-performers', [DashboardController::class, 'topPerformers'])->name('dashboard.top-performers');
    Route::get('/dashboard/product-wise-leads', [DashboardController::class, 'productWiseLeadCount'])->name('dashboard.product-wise-leads');
    Route::get('/dashboard/status-wise-leads', [DashboardController::class, 'statusWiseLeadCount'])->name('dashboard.status-wise-leads');


    // Test route
    Route::get('/test-leads-ajax', function () {
        return view('test-direct');
    });

    // Leads Management
    // Leads Management
    Route::middleware('can:leads.view')->group(function () {
        Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');

        // Create Lead — requires leads.create permission
        Route::middleware('can:leads.create')->group(function () {
            Route::get('/leads/create', [LeadController::class, 'create'])->name('leads.create');
            Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
        });

        // Bulk Operations (Static routes first)
        Route::post('/leads/bulk-reassign', [LeadController::class, 'bulkReassign'])->name('leads.bulk-reassign');
        Route::delete('/leads/bulk-delete', [LeadController::class, 'bulkDelete'])->name('leads.bulk-delete')->middleware('can:leads.delete');
        Route::post('/leads/bulk-assign-product', [LeadController::class, 'bulkAssignProduct'])->name('leads.bulk-assign-product');

        // Lead Query Builder API — used by embedded panel in Leads index
        Route::get('/leads/query-builder/field-schema', [\App\Http\Controllers\Admin\LeadQueryBuilderController::class, 'fieldSchema'])->name('leads.query-builder.schema');
        Route::post('/leads/query-builder/execute', [\App\Http\Controllers\Admin\LeadQueryBuilderController::class, 'execute'])->name('leads.query-builder.execute');

        // Individual Lead Operations
        Route::get('/leads/{id}', [LeadController::class, 'show'])->name('leads.show');

        // Edit/Update Lead — requires leads.edit permission
        Route::middleware('can:leads.edit')->group(function () {
            Route::get('/leads/{id}/edit', [LeadController::class, 'edit'])->name('leads.edit');
            Route::put('/leads/{id}', [LeadController::class, 'update'])->name('leads.update');
        });

        Route::delete('/leads/{id}', [LeadController::class, 'destroy'])->name('leads.destroy')->middleware('can:leads.delete');
        Route::post('/leads/{id}/reassign', [LeadController::class, 'reassign'])->name('leads.reassign');

        // Lead Moderation (Block & Report)
        Route::post('/leads/{id}/block', [\App\Http\Controllers\Admin\LeadModerationController::class, 'block'])->name('leads.block');
        Route::post('/leads/{id}/unblock', [\App\Http\Controllers\Admin\LeadModerationController::class, 'unblock'])->name('leads.unblock');
        Route::post('/leads/{id}/report', [\App\Http\Controllers\Admin\LeadModerationController::class, 'report'])->name('leads.report');
        Route::post('/leads/{id}/unreport', [\App\Http\Controllers\Admin\LeadModerationController::class, 'unreport'])->name('leads.unreport');
        Route::post('/leads/{id}/toggle-proper', [\App\Http\Controllers\Admin\LeadModerationController::class, 'toggleProper'])->name('leads.toggle-proper');

        Route::get('/leads/overdue/list', [LeadController::class, 'overdueLeads'])->name('leads.overdue');
        Route::get('/leads/unattended/list', [LeadController::class, 'unattendedLeads'])->name('leads.unattended');

        // Call Records
        Route::prefix('call-records')->name('call-records.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\CallRecordController::class, 'index'])->name('index');
            Route::get('/data', [\App\Http\Controllers\Admin\CallRecordController::class, 'getData'])->name('data');
            Route::get('/documents', [\App\Http\Controllers\Admin\CallRecordController::class, 'getDocuments'])->name('documents');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\CallRecordController::class, 'destroy'])->name('destroy');
        });

        // Bulk Import
        Route::get('/leads-import/form', [LeadController::class, 'showImportForm'])->name('leads.import.form');
        Route::post('/leads-import', [LeadController::class, 'import'])->name('leads.import');
        Route::get('/leads-import/template', [LeadController::class, 'downloadTemplate'])->name('leads.import.template');

        // Leads Export
        Route::get('/leads/export/excel', [LeadController::class, 'exportExcel'])->name('leads.export.excel');
        Route::get('/leads/export/pdf', [LeadController::class, 'exportPDF'])->name('leads.export.pdf');

        // Customer Management
        Route::resource('customers', \App\Http\Controllers\Admin\CustomerController::class)->only(['index', 'show']);

        // Sales Activity Monitor
        Route::get('sales-activities', [\App\Http\Controllers\Admin\SalesActivityController::class, 'index'])->name('sales-activities.index');
        Route::post('sales-activities/fetch', [\App\Http\Controllers\Admin\SalesActivityController::class, 'fetchActivities'])->name('sales-activities.fetch');
    });


    // Users List (for dropdowns)
    Route::get('/users/list', function () {
        try {
            // Try to get users with specific roles if Spatie is available
            if (method_exists(\App\Models\User::class, 'role')) {
                $users = \App\Models\User::role(['Sales Executive', 'Team Lead', 'Manager'])
                    ->where('is_active', true)
                    ->get(['id', 'name']);
            } else {
                // Fallback: get all active users
                $users = \App\Models\User::where('is_active', true)
                    ->get(['id', 'name']);
            }
            return response()->json(['success' => true, 'data' => $users]);
        } catch (\Exception $e) {
            // If there's any error, return all active users
            $users = \App\Models\User::where('is_active', true)
                ->get(['id', 'name']);
            return response()->json(['success' => true, 'data' => $users]);
        }
    })->name('users.list');

    // Role & Permission Management
    Route::middleware('can:roles.view')->group(function () {
        Route::resource('roles', \App\Http\Controllers\Admin\RoleManagementController::class);
        Route::resource('permissions', \App\Http\Controllers\Admin\PermissionManagementController::class);
    });

    // User & Team Management
    Route::middleware('can:users.view')->group(function () {
        Route::get('/users', [\App\Http\Controllers\Admin\UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/performance', [\App\Http\Controllers\Admin\UserManagementController::class, 'performance'])->name('users.performance');
        Route::get('/users/create', [\App\Http\Controllers\Admin\UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [\App\Http\Controllers\Admin\UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{id}', [\App\Http\Controllers\Admin\UserManagementController::class, 'show'])->name('users.show');
        Route::get('/users/{id}/edit', [\App\Http\Controllers\Admin\UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/users/{id}', [\App\Http\Controllers\Admin\UserManagementController::class, 'update'])->name('users.update');
        Route::delete('/users/{id}', [\App\Http\Controllers\Admin\UserManagementController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{id}/toggle-status', [\App\Http\Controllers\Admin\UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');

        // Marketing/Agency Team Management
        Route::resource('marketing-teams', \App\Http\Controllers\Admin\TeamManagementController::class)->except(['create', 'show']);

        // Sales Team Management
        Route::prefix('teams')->name('teams.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\SalesTeamController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Admin\SalesTeamController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Admin\SalesTeamController::class, 'store'])->name('store');
            Route::get('/{id}', [\App\Http\Controllers\Admin\SalesTeamController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [\App\Http\Controllers\Admin\SalesTeamController::class, 'edit'])->name('edit');
            Route::put('/{id}', [\App\Http\Controllers\Admin\SalesTeamController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\SalesTeamController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/toggle-status', [\App\Http\Controllers\Admin\SalesTeamController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{id}/members', [\App\Http\Controllers\Admin\SalesTeamController::class, 'addMember'])->name('members.add');
            Route::delete('/{id}/members/{userId}', [\App\Http\Controllers\Admin\SalesTeamController::class, 'removeMember'])->name('members.remove');
            Route::get('/{id}/available-members', [\App\Http\Controllers\Admin\SalesTeamController::class, 'getAvailableMembers'])->name('members.available');
        });

        // Sales Targets
        Route::prefix('targets')->name('targets.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\SalesTargetController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\Admin\SalesTargetController::class, 'store'])->name('store');
            Route::put('/{id}', [\App\Http\Controllers\Admin\SalesTargetController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\SalesTargetController::class, 'destroy'])->name('destroy');
            Route::get('/{id}', [\App\Http\Controllers\Admin\SalesTargetController::class, 'show'])->name('show');
            Route::get('/{id}/progress', [\App\Http\Controllers\Admin\SalesTargetController::class, 'getProgress'])->name('progress');
            Route::post('/{id}/update-achievement', [\App\Http\Controllers\Admin\SalesTargetController::class, 'updateAchievement'])->name('update-achievement');
        });

        // Activities & Audit
        Route::prefix('activities')->name('activities.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\ActivityController::class, 'index'])->name('index');
            Route::get('/stats', [\App\Http\Controllers\Admin\ActivityController::class, 'stats'])->name('stats');
            Route::get('/{id}', [\App\Http\Controllers\Admin\ActivityController::class, 'show'])->name('show');
        });
    });

    // Reports & Analytics
    Route::middleware('can:reports.view')->group(function () {
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/lead-source', [\App\Http\Controllers\Admin\ReportController::class, 'leadSource'])->name('lead-source');
            Route::get('/campaign-roi', [\App\Http\Controllers\Admin\ReportController::class, 'campaignROI'])->name('campaign-roi');
            Route::get('/conversion-funnel', [\App\Http\Controllers\Admin\ReportController::class, 'conversionFunnel'])->name('conversion-funnel');
            Route::get('/sales-performance', [\App\Http\Controllers\Admin\ReportController::class, 'salesPerformance'])->name('sales-performance');
            Route::get('/user-status', [\App\Http\Controllers\Admin\ReportController::class, 'userStatus'])->name('user-status');
            Route::get('/follow-up-efficiency', [\App\Http\Controllers\Admin\ReportController::class, 'followUpEfficiency'])->name('follow-up-efficiency');
            Route::get('/call-log', [\App\Http\Controllers\Admin\ReportController::class, 'callLogReport'])->name('call-log');
            Route::get('/call-log-analysis', [\App\Http\Controllers\Admin\ReportController::class, 'callHourlyAnalysis'])->name('call-log-analysis');
            Route::get('/lead-aging', [\App\Http\Controllers\Admin\ReportController::class, 'leadAging'])->name('lead-aging');
            Route::get('/lead-aging/details', [\App\Http\Controllers\Admin\ReportController::class, 'leadAgingDetails'])->name('lead-aging-details');

            // Export routes
            Route::get('/export/excel', [\App\Http\Controllers\Admin\ReportController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export/pdf', [\App\Http\Controllers\Admin\ReportController::class, 'exportPDF'])->name('export.pdf');

            // Report Settings
            Route::get('/settings', [\App\Http\Controllers\Admin\ReportSettingsController::class, 'index'])->name('settings');
            Route::post('/settings', [\App\Http\Controllers\Admin\ReportSettingsController::class, 'update'])->name('settings.update');
        });

        // Revenue Management
        Route::prefix('revenues')->name('revenues.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\RevenueController::class, 'index'])->name('index');
            Route::post('/{id}/approve', [\App\Http\Controllers\Admin\RevenueController::class, 'approve'])->name('approve');
            Route::post('/{id}/reject', [\App\Http\Controllers\Admin\RevenueController::class, 'reject'])->name('reject');
            Route::put('/{id}', [\App\Http\Controllers\Admin\RevenueController::class, 'update'])->name('update');
        });
    });

    // Campaign Management
    Route::middleware('can:campaigns.view')->group(function () {
        Route::prefix('campaigns')->name('campaigns.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\CampaignController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\Admin\CampaignController::class, 'store'])->name('store');
            Route::get('/{id}', [\App\Http\Controllers\Admin\CampaignController::class, 'show'])->name('show');
            Route::put('/{id}', [\App\Http\Controllers\Admin\CampaignController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\CampaignController::class, 'destroy'])->name('destroy');
            Route::get('/{id}/stats', [\App\Http\Controllers\Admin\CampaignController::class, 'stats'])->name('stats');
            Route::get('/sla', function () {
                return redirect()->route('admin.sla.configurations.index');
            })->name('sla');
        });

        // WhatsApp Automation Management
        Route::prefix('whatsapp')->name('whatsapp.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'index'])->name('index');
            Route::get('/settings', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'settings'])->name('settings');
            Route::get('/automations/create', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'createAutomation'])->name('automations.create');
            Route::post('/automations', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'storeAutomation'])->name('automations.store');
            Route::get('/automations/{id}/edit', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'editAutomation'])->name('automations.edit');
            Route::put('/automations/{id}', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'updateAutomation'])->name('automations.update');
            Route::post('/automations/{id}/toggle', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'toggleAutomation'])->name('automations.toggle');
            Route::delete('/automations/{id}', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'deleteAutomation'])->name('automations.destroy');
            Route::post('/automations/{id}/test', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'testAutomation'])->name('automations.test');
            Route::get('/messages', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'messageHistory'])->name('messages');
            Route::get('/analytics', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'analytics'])->name('analytics');
            Route::get('/templates', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'getTemplates'])->name('templates');
            Route::post('/templates/sync', [\App\Http\Controllers\Admin\WhatsappSettingsController::class, 'syncTemplates'])->name('templates.sync');
        });
    });

    // Settings & Configuration
    Route::middleware('can:settings.view')->group(function () {
        Route::prefix('sla')->name('sla.')->group(function () {
            Route::get('/configurations', [\App\Http\Controllers\Admin\SlaConfigurationController::class, 'index'])->name('configurations.index');
            Route::post('/configurations', [\App\Http\Controllers\Admin\SlaConfigurationController::class, 'store'])->name('configurations.store');
            Route::get('/configurations/{id}', [\App\Http\Controllers\Admin\SlaConfigurationController::class, 'show'])->name('configurations.show');
            Route::put('/configurations/{id}', [\App\Http\Controllers\Admin\SlaConfigurationController::class, 'update'])->name('configurations.update');
            Route::delete('/configurations/{id}', [\App\Http\Controllers\Admin\SlaConfigurationController::class, 'destroy'])->name('configurations.destroy');
            Route::post('/configurations/{id}/duplicate', [\App\Http\Controllers\Admin\SlaConfigurationController::class, 'duplicate'])->name('configurations.duplicate');
            Route::get('/dashboard', [\App\Http\Controllers\Admin\SlaMonitoringController::class, 'dashboard'])->name('dashboard');
            Route::get('/violations', [\App\Http\Controllers\Admin\SlaMonitoringController::class, 'violations'])->name('violations');
            Route::get('/compliance', [\App\Http\Controllers\Admin\SlaMonitoringController::class, 'compliance'])->name('compliance');
            Route::get('/export', [\App\Http\Controllers\Admin\SlaMonitoringController::class, 'export'])->name('export');
        });

        Route::prefix('languages')->name('languages.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\LanguageController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\Admin\LanguageController::class, 'store'])->name('store');
            Route::get('/{id}', [\App\Http\Controllers\Admin\LanguageController::class, 'show'])->name('show');
            Route::put('/{id}', [\App\Http\Controllers\Admin\LanguageController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\LanguageController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\LanguageController::class, 'toggleStatus'])->name('toggle');
        });

        Route::prefix('products')->name('products.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\ProductController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\Admin\ProductController::class, 'store'])->name('store');
            Route::get('/documents/{id}/view', [\App\Http\Controllers\Admin\ProductController::class, 'viewDocument'])->name('documents.view');
            Route::get('/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'show'])->name('show');
            Route::put('/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\ProductController::class, 'toggleStatus'])->name('toggle');
            Route::post('/{id}/documents', [\App\Http\Controllers\Admin\ProductController::class, 'uploadDocument'])->name('documents.upload');
            Route::delete('/{id}/documents/{documentId}', [\App\Http\Controllers\Admin\ProductController::class, 'deleteDocument'])->name('documents.destroy');
        });

        Route::prefix('lead-statuses')->name('lead-statuses.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\LeadStatusController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\Admin\LeadStatusController::class, 'store'])->name('store');
            Route::get('/parents', [\App\Http\Controllers\Admin\LeadStatusController::class, 'getParentStatuses'])->name('parents');
            Route::get('/{id}', [\App\Http\Controllers\Admin\LeadStatusController::class, 'show'])->name('show');
            Route::put('/{id}', [\App\Http\Controllers\Admin\LeadStatusController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\LeadStatusController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\LeadStatusController::class, 'toggleStatus'])->name('toggle');
        });

        // (Filters moved to own permission group below)

        Route::get('/app-settings', [\App\Http\Controllers\Admin\AppSettingsController::class, 'index'])->name('app-settings.index');
        Route::post('/app-settings', [\App\Http\Controllers\Admin\AppSettingsController::class, 'update'])->name('app-settings.update');

        Route::resource('meta-credentials', \App\Http\Controllers\Admin\MetaCredentialController::class);
        Route::get('/settings', function () {
            return view('admin.app-settings.index'); })->name('settings');

        // Policy Pages Management
        Route::prefix('policy-pages')->name('policy-pages.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\PolicyPageController::class, 'index'])->name('index');
            Route::get('/{slug}/edit', [\App\Http\Controllers\Admin\PolicyPageController::class, 'edit'])->name('edit');
            Route::put('/{slug}', [\App\Http\Controllers\Admin\PolicyPageController::class, 'update'])->name('update');
        });

        // Maintenance
        Route::post('/maintenance/clear-cache', [\App\Http\Controllers\Admin\MaintenanceController::class, 'clearCache'])->name('maintenance.clear-cache');
    });

    // Filters Management (own permission group, independent of settings.view)
    // IMPORTANT: Static routes (/create, /preview) must come BEFORE dynamic /{id} routes
    Route::middleware('can:filters.view')->prefix('filters')->name('filters.')->group(function () {
        // --- Static routes first (must be before /{id}) ---
        Route::get('/',        [\App\Http\Controllers\Admin\LeadFilterController::class, 'index'])->name('index');
        Route::post('/preview',[\App\Http\Controllers\Admin\LeadFilterController::class, 'preview'])->name('preview');
        Route::get('/create',  [\App\Http\Controllers\Admin\LeadFilterController::class, 'create'])->name('create')->middleware('can:filters.create');
        Route::post('/',       [\App\Http\Controllers\Admin\LeadFilterController::class, 'store'])->name('store')->middleware('can:filters.create');

        // --- Dynamic /{id} routes AFTER all static paths ---
        Route::get('/{id}',              [\App\Http\Controllers\Admin\LeadFilterController::class, 'show'])->name('show');
        Route::get('/{id}/edit',         [\App\Http\Controllers\Admin\LeadFilterController::class, 'edit'])->name('edit')->middleware('can:filters.edit');
        Route::put('/{id}',              [\App\Http\Controllers\Admin\LeadFilterController::class, 'update'])->name('update')->middleware('can:filters.edit');
        Route::post('/{id}/toggle-active',[\App\Http\Controllers\Admin\LeadFilterController::class, 'toggleActive'])->name('toggle-active')->middleware('can:filters.edit');
        Route::delete('/{id}',           [\App\Http\Controllers\Admin\LeadFilterController::class, 'destroy'])->name('destroy')->middleware('can:filters.delete');
    });

    // Live Mic (Special Access)
    Route::middleware('can:live_mic.access')->prefix('live-mic')->name('live-mic.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\LiveMicController::class, 'index'])->name('index');
        Route::post('/start', [\App\Http\Controllers\Admin\LiveMicController::class, 'start'])->name('start');
        Route::post('/stop', [\App\Http\Controllers\Admin\LiveMicController::class, 'stop'])->name('stop');
        Route::get('/sessions', [\App\Http\Controllers\Admin\LiveMicController::class, 'sessions'])->name('sessions');
        Route::get('/users', [\App\Http\Controllers\Admin\LiveMicController::class, 'users'])->name('users');
    });

    // System Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
//         Route::get('/', [\App\Http\Controllers\Admin\SystemNotificationController::class, 'index'])->name('index');
//         Route::get('/unread-count', [\App\Http\Controllers\Admin\SystemNotificationController::class, 'unreadCount'])->name('unread-count');
//         Route::post('/{id}/read', [\App\Http\Controllers\Admin\SystemNotificationController::class, 'markAsRead'])->name('read');
//         Route::post('/mark-all-read', [\App\Http\Controllers\Admin\SystemNotificationController::class, 'markAllAsRead'])->name('mark-all-read');
    });

    // ── Stage SLA Configuration ────────────────────────────────────────────────
    Route::prefix('sla/stage-config')->name('sla.stage.')->group(function () {
        Route::get('/',                         [\App\Http\Controllers\Admin\StageSlaController::class, 'index'])->name('index');
        Route::get('/notifications',            [\App\Http\Controllers\Admin\StageSlaController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/mark-read', [\App\Http\Controllers\Admin\StageSlaController::class, 'markNotificationsAsRead'])->name('notifications.mark-read');
        Route::post('/',                        [\App\Http\Controllers\Admin\StageSlaController::class, 'store'])->name('store');
        Route::put('/{id}',                     [\App\Http\Controllers\Admin\StageSlaController::class, 'update'])->name('update');
        Route::patch('/{id}/toggle-active',     [\App\Http\Controllers\Admin\StageSlaController::class, 'toggleActive'])->name('toggle-active');
        Route::delete('/{id}',                  [\App\Http\Controllers\Admin\StageSlaController::class, 'destroy'])->name('destroy');
        Route::post('/reset-defaults',          [\App\Http\Controllers\Admin\StageSlaController::class, 'resetDefaults'])->name('reset-defaults');
    });
});

// Public Routes for Facebook App Compliance (No Authentication Required)
Route::get('/privacy-policy', function () {
    $page = \App\Models\PolicyPage::getBySlug('privacy-policy');
    return view('policy-page', compact('page'));
});

Route::get('/terms-and-conditions', function () {
    $page = \App\Models\PolicyPage::getBySlug('terms-and-conditions');
    return view('policy-page', compact('page'));
});

Route::get('/data-deletion', function () {
    $page = \App\Models\PolicyPage::getBySlug('data-deletion');
    return view('policy-page', compact('page'));
});

// Queue worker route — called by Hostinger cron via curl
// Cron: * * * * * curl -s https://yourdomain.com/run-queue > /dev/null 2>&1
Route::get('/run-queue', function () {
    $start = microtime(true);
    $before = \Illuminate\Support\Facades\DB::table('jobs')->count();

    try {
        \Illuminate\Support\Facades\Artisan::call('queue:work', [
            '--stop-when-empty' => true,
            '--tries'           => 3,
            '--timeout'         => 55,
            '--memory'          => 128,
        ]);
        $output = \Illuminate\Support\Facades\Artisan::output();
    } catch (\Throwable $e) {
        $output = 'Error: ' . $e->getMessage();
    }

    $after   = \Illuminate\Support\Facades\DB::table('jobs')->count();
    $elapsed = round(microtime(true) - $start, 2);
    $processed = $before - $after;

    return response()->json([
        'status'     => 'ok',
        'jobs_before' => $before,
        'jobs_after'  => $after,
        'processed'   => $processed,
        'elapsed_sec' => $elapsed,
        'artisan_output' => trim($output),
        'timestamp'  => now()->toDateTimeString(),
    ]);
});

// Temporary Route to debug queue on production
Route::get('/queue-debug', function () {
    $output = "=========================================\n";
    $output .= "  QUEUE DEBUG PANEL\n";
    $output .= "=========================================\n\n";

    try {
        // 1. Check if jobs table exists
        $jobsTableExists = \Illuminate\Support\Facades\Schema::hasTable('jobs');
        $output .= "1. jobs table exists: " . ($jobsTableExists ? '✅ YES' : '❌ NO - RUN MIGRATE!') . "\n";

        if ($jobsTableExists) {
            $pendingCount = \Illuminate\Support\Facades\DB::table('jobs')->count();
            $output .= "   Pending jobs in queue: {$pendingCount}\n";
        }

        // 2. Check failed_jobs table
        $failedTableExists = \Illuminate\Support\Facades\Schema::hasTable('failed_jobs');
        $output .= "\n2. failed_jobs table exists: " . ($failedTableExists ? '✅ YES' : '❌ NO') . "\n";
        if ($failedTableExists) {
            $failedCount = \Illuminate\Support\Facades\DB::table('failed_jobs')->count();
            $output .= "   Failed jobs: {$failedCount}\n";
            if ($failedCount > 0) {
                $failed = \Illuminate\Support\Facades\DB::table('failed_jobs')->latest('failed_at')->first();
                $payload = json_decode($failed->payload, true);
                $output .= "   Last failure: " . ($payload['displayName'] ?? 'unknown') . "\n";
                $output .= "   Error: " . substr($failed->exception, 0, 300) . "\n";
            }
        }

        // 3. Dispatch a test job
        $output .= "\n3. Dispatching test job...\n";
        \App\Jobs\ProcessMetaLead::dispatch('debug_test_' . time(), 'form_debug', 'page_debug');
        if ($jobsTableExists) {
            $newCount = \Illuminate\Support\Facades\DB::table('jobs')->count();
            $output .= "   Jobs after dispatch: {$newCount} " . ($newCount > 0 ? '✅ Dispatch working!' : '❌ Dispatch failed silently') . "\n";
        }

        // 4. QUEUE_CONNECTION env
        $output .= "\n4. QUEUE_CONNECTION = " . config('queue.default') . "\n";
        $output .= "   DB_CONNECTION = " . config('database.default') . "\n";

        // 5. Show last 30 lines of meta.log
        $logPath = storage_path('logs/meta.log');
        $output .= "\n5. Last 20 lines of meta.log:\n";
        if (file_exists($logPath)) {
            $lines = array_slice(file($logPath), -20);
            $output .= implode('', $lines);
        } else {
            $output .= "   ⚠️ meta.log does not exist yet\n";
        }

    } catch (\Exception $e) {
        $output .= "\n❌ Exception: " . $e->getMessage() . "\n";
        $output .= $e->getTraceAsString() . "\n";
    }

    return response("<pre style='background:#1a1a24;color:#00ff66;padding:20px;font-family:monospace;border-radius:8px;font-size:13px;white-space:pre-wrap;'>{$output}</pre>");
});

// Temporary Route to test scheduled commands from your web browser
Route::get('/run-scheduler-test', function () {
    $output = "=========================================\n";
    $output .= "  LARAVEL CONSOLE COMMAND TESTER        \n";
    $output .= "=========================================\n\n";
    
    try {
        $output .= "1. Testing WhatsApp Customer Reminders (Dry-Run):\n";
        \Illuminate\Support\Facades\Artisan::call('whatsapp:send-customer-reminders', ['--dry-run' => true]);
        $output .= \Illuminate\Support\Facades\Artisan::output() . "\n";
        
        $output .= "2. Testing WhatsApp Follow-up Reminders (Dry-Run / Window=30):\n";
        \Illuminate\Support\Facades\Artisan::call('whatsapp:send-followup-reminders', ['--window' => 30]);
        $output .= \Illuminate\Support\Facades\Artisan::output() . "\n";

        $output .= "3. General Laravel Scheduler Check:\n";
        \Illuminate\Support\Facades\Artisan::call('schedule:list');
        $output .= \Illuminate\Support\Facades\Artisan::output() . "\n";
        
    } catch (\Exception $e) {
        $output .= "❌ Exception Encountered: " . $e->getMessage() . "\n";
    }
    
    return response("<pre style='background: #1a1a24; color: #00ff66; padding: 20px; font-family: monospace; border-radius: 8px; font-size: 14px;'>{$output}</pre>");
});

