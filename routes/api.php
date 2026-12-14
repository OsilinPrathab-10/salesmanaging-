<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// App Settings
Route::get('/app-settings', [\App\Http\Controllers\Api\AppSettingsController::class, 'index']);
Route::post('/app-settings', [\App\Http\Controllers\Api\AppSettingsController::class, 'update']);

// Meta Lead Ads Webhook (Public - No Authentication)
Route::prefix('webhooks/meta')->group(function () {
    Route::get('/leadgen', [\App\Http\Controllers\Api\MetaWebhookController::class, 'verify']);
    Route::post('/leadgen', [\App\Http\Controllers\Api\MetaWebhookController::class, 'handleLeadgen']);
});

// Gallabox Webhook (Public - No Authentication)
Route::prefix('webhook/gallabox')->group(function () {
    Route::get('/lead', [\App\Http\Controllers\Api\GallaboxWebhookController::class, 'verify']);
    Route::post('/lead', [\App\Http\Controllers\Api\GallaboxWebhookController::class, 'handleLead']);
});

// Google Forms Webhook (Public - Secured by shared secret)
Route::post(
    'webhooks/google-form',
    [\App\Http\Controllers\Api\GoogleFormWebhookController::class, 'handle']
);

// Public Authentication Routes
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// Location API (India States & Cities) - Publicly Accessible
Route::prefix('locations')->group(function () {
    Route::get('/india', [\App\Http\Controllers\Api\LocationController::class, 'getIndiaLocations']);
    Route::get('/states', [\App\Http\Controllers\Api\LocationController::class, 'getStates']);
    Route::get('/states/{stateId}', [\App\Http\Controllers\Api\LocationController::class, 'getStateById']);
    Route::get('/states/{stateId}/cities', [\App\Http\Controllers\Api\LocationController::class, 'getCitiesByState']);
    Route::get('/cities/{cityId}', [\App\Http\Controllers\Api\LocationController::class, 'getCityById']);
});

// External Lead Submission API (Public - Secured by X-API-KEY header)
Route::post(
    '/leads',
    [\App\Http\Controllers\Api\ExternalLeadController::class, 'store']
)->middleware(['api', 'throttle:60,1', 'validate.api.key']);

Route::middleware('auth:sanctum')->get(
    '/follow-ups/missed-updates',
    [\App\Http\Controllers\Api\FollowUpController::class, 'missedUpdates']
);

// Protected Routes (Require Authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Auth Routes
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [AuthController::class, 'profile']);
    });

    // Lead Form Options (for dropdowns)
    Route::get('/lead-form-options', [\App\Http\Controllers\Api\LeadFormOptionsController::class, 'index']);
    Route::get('/languages', [\App\Http\Controllers\Api\LeadApiController::class, 'getLanguages']);

    // Dashboard Statistics
    Route::get('/dashboard', [\App\Http\Controllers\Api\DashboardController::class, 'index']);
    Route::get('/dashboard/assigned-leads', [DashboardController::class, 'assignedLeads']);
    Route::get('/dashboard/missed-followups', [DashboardController::class, 'missedFollowUps']);
    Route::get('/dashboard/pending-followups', [DashboardController::class, 'pendingFollowUps']);

    // Lead Filter Management Routes
    Route::prefix('filters')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\LeadFilterApiController::class, 'index']);
        Route::get('/{id}', [\App\Http\Controllers\Api\LeadFilterApiController::class, 'show']);
        Route::post('/', [\App\Http\Controllers\Api\LeadFilterApiController::class, 'store']);
        Route::put('/{id}', [\App\Http\Controllers\Api\LeadFilterApiController::class, 'update']);
        Route::delete('/{id}', [\App\Http\Controllers\Api\LeadFilterApiController::class, 'destroy']);
    });

    // Lead Management Routes
    Route::prefix('leads')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\LeadApiController::class, 'index']);
        Route::post('/add', [\App\Http\Controllers\Api\LeadApiController::class, 'store']);
        Route::get('/statistics', [\App\Http\Controllers\Api\LeadApiController::class, 'statistics']);
        Route::get('/blocked', [\App\Http\Controllers\Api\LeadApiController::class, 'getBlockedLeads']);
        Route::get('/reported', [\App\Http\Controllers\Api\LeadApiController::class, 'getReportedLeads']);
        Route::get('/reassign/eligible-users', [\App\Http\Controllers\Api\LeadApiController::class, 'getEligibleSalesUsers']);

        // Dynamic Query Builder (mobile)
        Route::get('/query-builder/field-schema', [\App\Http\Controllers\Api\LeadQueryBuilderApiController::class, 'fieldSchema']);
        Route::post('/query-builder/execute', [\App\Http\Controllers\Api\LeadQueryBuilderApiController::class, 'execute']);

        Route::get('/{id}/call-history', [\App\Http\Controllers\Api\LeadApiController::class, 'getCallHistory']);
        Route::get('/{id}', [\App\Http\Controllers\Api\LeadApiController::class, 'show']);
        Route::put('/{id}', [\App\Http\Controllers\Api\LeadApiController::class, 'update']);
        Route::patch('/{id}', [\App\Http\Controllers\Api\LeadApiController::class, 'update']);
        Route::post('/{id}/reassign', [\App\Http\Controllers\Api\LeadApiController::class, 'reassign']);

        // New endpoints
        Route::post('/{id}/upload-document', [\App\Http\Controllers\Api\LeadApiController::class, 'uploadDocument']);
        Route::put('/{id}/notes', [\App\Http\Controllers\Api\LeadApiController::class, 'updateNotes']);
        Route::patch('/{id}/notes', [\App\Http\Controllers\Api\LeadApiController::class, 'updateNotes']);
        Route::get('/{id}/timeline', [\App\Http\Controllers\Api\LeadApiController::class, 'getTimeline']);
        Route::get('/{id}/documents', [\App\Http\Controllers\Api\LeadApiController::class, 'getAllDocuments']);
        Route::get('/{id}/documents/{documentId}', [\App\Http\Controllers\Api\LeadApiController::class, 'getDocument']);

        // Block and Report endpoints
        Route::post('/{id}/block', [\App\Http\Controllers\Api\LeadApiController::class, 'blockLead']);
        Route::post('/{id}/unblock', [\App\Http\Controllers\Api\LeadApiController::class, 'unblockLead']);
        Route::post('/{id}/report', [\App\Http\Controllers\Api\LeadApiController::class, 'reportLead']);
        Route::post('/{id}/unreport', [\App\Http\Controllers\Api\LeadApiController::class, 'unreportLead']);

        // Contact Saved Status
        Route::post('/{id}/mark-contact-saved', [\App\Http\Controllers\Api\LeadApiController::class, 'markContactSaved']);

        // Proper Lead Status
        Route::post('/{id}/mark-proper', [\App\Http\Controllers\Api\LeadApiController::class, 'markProperLead']);

        // Lead Attachments
        Route::get('/{lead}/attachments', [\App\Http\Controllers\Api\LeadAttachmentApiController::class, 'index']);
        Route::post('/{lead}/attachments', [\App\Http\Controllers\Api\LeadAttachmentApiController::class, 'store']);

        // Lead KYC Documents
        Route::get('/{lead}/kyc-documents', [\App\Http\Controllers\Api\LeadAttachmentApiController::class, 'indexKYC']);
        Route::post('/{lead}/kyc-documents', [\App\Http\Controllers\Api\LeadAttachmentApiController::class, 'storeKYC']);
    });

    // Attachment Management Routes
    Route::prefix('attachments')->group(function () {
        Route::get('/{id}', [\App\Http\Controllers\Api\LeadAttachmentApiController::class, 'show']);
        Route::delete('/{id}', [\App\Http\Controllers\Api\LeadAttachmentApiController::class, 'destroy']);
    });

    // Call Recording Routes (for Flutter App)
    Route::prefix('calls')->group(function () {
        Route::post('/upload-recording', [\App\Http\Controllers\Api\CallRecordingController::class, 'uploadRecording']);
        Route::get('/{id}/recording', [\App\Http\Controllers\Api\CallRecordingController::class, 'getRecording']);
        Route::get('/lead/{leadId}/recordings', [\App\Http\Controllers\Api\CallRecordingController::class, 'getLeadRecordings']);
    });

    // Call Log Routes (with auto lead creation)
    Route::prefix('call-logs')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\CallLogController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Api\CallLogController::class, 'store']);
        Route::get('/analysis', [\App\Http\Controllers\Api\CallLogController::class, 'analysis']);
        Route::get('/{id}', [\App\Http\Controllers\Api\CallLogController::class, 'show']);
    });

    // Call Durations Route (Direct logging to accurate table)
    Route::post('/call-durations', [\App\Http\Controllers\Api\CallDurationController::class, 'store']);

    // Lead Status Routes
    Route::get('/lead-statuses', [\App\Http\Controllers\Api\LeadStatusController::class, 'index']);
    Route::get('/lead-statuses/{id}/children', [\App\Http\Controllers\Api\LeadStatusController::class, 'getChildren']);

    // Follow-Up Management Routes (consolidated)
    Route::prefix('follow-ups')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\FollowUpController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Api\FollowUpController::class, 'store']);
        Route::get('/reminders', [\App\Http\Controllers\Api\FollowUpReminderController::class, 'getReminders']);
        Route::get('/recent', [\App\Http\Controllers\Api\FollowUpController::class, 'recent']);
        Route::get('/{id}', [\App\Http\Controllers\Api\FollowUpController::class, 'show']);
        Route::put('/{id}', [\App\Http\Controllers\Api\FollowUpController::class, 'update']);
        Route::patch('/{id}', [\App\Http\Controllers\Api\FollowUpController::class, 'update']);

        // Reminder actions
        Route::post('/{id}/snooze', [\App\Http\Controllers\Api\FollowUpReminderController::class, 'snoozeReminder']);
        Route::post('/{id}/dismiss', [\App\Http\Controllers\Api\FollowUpReminderController::class, 'dismissReminder']);
        Route::post('/{id}/confirm-scheduled', [\App\Http\Controllers\Api\FollowUpReminderController::class, 'confirmScheduled']);
    });



    // Revenue Tracking
    Route::prefix('revenue')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\RevenueApiController::class, 'index']);
        Route::post('/update', [\App\Http\Controllers\Api\RevenueApiController::class, 'updateRevenue']);
        Route::get('/product-customers/{product_id}', [\App\Http\Controllers\Api\RevenueApiController::class, 'getProductCustomers']);
    });

    // Performance and Report
    Route::get('/performance/report', [\App\Http\Controllers\Api\PerformanceReportController::class, 'getReport']);
    Route::get('/performance/product-performance', [\App\Http\Controllers\Api\PerformanceReportController::class, 'getProductPerformanceReport']);
    Route::get('/performance/eod-report', [\App\Http\Controllers\Api\PerformanceReportController::class, 'getEodReport']);

    // Customer Management
    Route::prefix('customers')->group(function () {
        // Summary / list views
        Route::get('/', [\App\Http\Controllers\Api\CustomerApiController::class, 'index']);
        Route::get('/product-summary', [\App\Http\Controllers\Api\CustomerApiController::class, 'productSummary']);
        Route::get('/by-product', [\App\Http\Controllers\Api\CustomerApiController::class, 'byProduct']);
        Route::post('/update-payment', [\App\Http\Controllers\Api\CustomerApiController::class, 'updatePayment']);

        // Dashboard: all upcoming/overdue reminders for the authenticated user
        Route::get('/reminders/upcoming', [\App\Http\Controllers\Api\CustomerApiController::class, 'upcomingReminders']);
        Route::get('/reminders/all', [\App\Http\Controllers\Api\CustomerApiController::class, 'allReminders']);

        // Per-customer reminder CRUD
        Route::get('/{customerId}/reminders', [\App\Http\Controllers\Api\CustomerApiController::class, 'listReminders']);
        Route::post('/{customerId}/reminders', [\App\Http\Controllers\Api\CustomerApiController::class, 'storeReminder']);
        Route::put('/{customerId}/reminders/{reminderId}', [\App\Http\Controllers\Api\CustomerApiController::class, 'updateReminder']);
        Route::patch('/{customerId}/reminders/{reminderId}', [\App\Http\Controllers\Api\CustomerApiController::class, 'updateReminder']);
        Route::delete('/{customerId}/reminders/{reminderId}', [\App\Http\Controllers\Api\CustomerApiController::class, 'deleteReminder']);
    });



    // Profile Management
    Route::prefix('profile')->group(function () {
        Route::post('/update', [\App\Http\Controllers\Api\ProfileApiController::class, 'updateProfile']);
        Route::post('/change-password', [\App\Http\Controllers\Api\ProfileApiController::class, 'changePassword']);
    });

    // Device Token Management
    Route::prefix('devices')->group(function () {
        Route::post('/register', [\App\Http\Controllers\Api\DeviceTokenController::class, 'register']);
        Route::put('/update', [\App\Http\Controllers\Api\DeviceTokenController::class, 'update']);
        Route::delete('/unregister', [\App\Http\Controllers\Api\DeviceTokenController::class, 'unregister']);
        Route::get('/', [\App\Http\Controllers\Api\DeviceTokenController::class, 'index']);
    });

    // Notification Management
    Route::prefix('notifications')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\NotificationApiController::class, 'index']);
        Route::get('/unread-count', [\App\Http\Controllers\Api\NotificationApiController::class, 'unreadCount']);
        Route::post('/mark-all-read', [\App\Http\Controllers\Api\NotificationApiController::class, 'markAllAsRead']);
        Route::post('/{id}/read', [\App\Http\Controllers\Api\NotificationApiController::class, 'markAsRead']);
        Route::delete('/{id}', [\App\Http\Controllers\Api\NotificationApiController::class, 'destroy']);
    });

    // WhatsApp Templates
    Route::prefix('whatsapp-templates')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\WhatsappTemplateApiController::class, 'index']);
        Route::post('/sync', [\App\Http\Controllers\Api\WhatsappTemplateApiController::class, 'sync']);
        Route::post('/send', [\App\Http\Controllers\Api\WhatsappTemplateApiController::class, 'send']);
    });

    // Products
    Route::get('/products', [\App\Http\Controllers\Api\LeadApiController::class, 'getProducts']);

    // Legacy route for backward compatibility
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // ═══ Live Mic Audio Streaming ═══
    Route::prefix('live-mic')->group(function () {
        // Mobile app POSTs audio chunks here (Option B)
        Route::post('/chunk', [\App\Http\Controllers\Api\LiveMicApiController::class, 'receiveChunk']);
        // Mobile polls this to know when to stop recording
        Route::get('/session/{sessionId}/status', [\App\Http\Controllers\Api\LiveMicApiController::class, 'sessionStatus']);
    });

    // ═══ WebSocket Auth ═══
    // Bala calls this: POST /api/broadcasting/auth
    \Illuminate\Support\Facades\Broadcast::routes(['middleware' => ['auth:sanctum']]);

});
