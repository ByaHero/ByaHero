<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SosController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\BusController;
use App\Http\Controllers\LostAndFoundController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ConductorController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AppVersionController;

// Readiness is independent of the session table, and never returns credentials or user data.
Route::get('/health', function () {
    try {
        \Illuminate\Support\Facades\DB::select('SELECT 1');
        $requiredTables = ['users', 'busses', 'bus_operations'];
        if (config('session.driver') === 'database') {
            $requiredTables[] = config('session.table', 'sessions');
        }
        if (config('cache.default') === 'database') {
            $requiredTables[] = config('cache.stores.database.table', 'cache');
        }
        foreach ($requiredTables as $table) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($table)) {
                return response()->json(['ready' => false], 503);
            }
        }
        return response()->json(['ready' => true]);
    } catch (\Throwable $e) {
        return response()->json(['ready' => false], 503);
    }
});

// Public stateless endpoints (outside StartSession so they never emit Set-Cookie that overwrites an active session)
Route::get('/app-version', [AppVersionController::class, 'getVersion']);
Route::get('/ping', function () {
    return response()->json(['success' => true, 'status' => 'online', 'message' => 'ByaHero Laravel API is warm']);
});
Route::get('/buses', [BusController::class, 'getBuses']);
Route::get('/buses/stops-terminal', [BusController::class, 'getBusStopsTerminal']);
Route::get('/map-data', [BusController::class, 'getMapData']);

Route::middleware([
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \App\Http\Middleware\RequireApiSession::class,
])->group(function () {
    Route::post('/auth', [AuthController::class, 'handle'])->middleware('throttle:auth-actions');
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/sos/send', [SosController::class, 'sendSosAlert']);
    Route::get('/sos/alerts', [SosController::class, 'getSosAlerts']);

    Route::get('/group/view', [GroupController::class, 'groupView']);
    Route::post('/group/join', [GroupController::class, 'joinCircle']);
    Route::post('/group/remove', [GroupController::class, 'removeFriend']);
    Route::get('/group/invite-code', [GroupController::class, 'getInviteCode']);

    Route::get('/settings/fetch', [SettingsController::class, 'fetch']);
    Route::post('/settings/update', [SettingsController::class, 'update']);
    Route::get('/settings/privacy', [SettingsController::class, 'getPrivacy']);
    Route::get('/settings/share-location', [SettingsController::class, 'getShareLocation']);
    Route::get('/settings/feedback', [SettingsController::class, 'getFeedback']);
    Route::post('/settings/feedback', [SettingsController::class, 'submitFeedback']);
    Route::post('/settings/feedback/delete', [SettingsController::class, 'deleteFeedback']);

    Route::post('/fcm/register', [NotificationController::class, 'registerFcmToken']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'getUnreadCount']);
    Route::get('/notifications/unread-status', [NotificationController::class, 'getUnreadStatus']);
    Route::get('/notifications/fetch', [NotificationController::class, 'getNotifications']);
    Route::post('/notifications/mark-read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/create', [NotificationController::class, 'createNotification']);
    Route::get('/notifications', [NotificationController::class, 'notificationsIndex']);
    Route::delete('/notifications/clear', [NotificationController::class, 'clearAll']);

    Route::get('/buses/sync', [BusController::class, 'getSyncData']);
    Route::get('/buses/history', [BusController::class, 'getRideHistory']);
    Route::post('/location/update', [BusController::class, 'updateUserLocation']);
    Route::get('/waiting/status', [BusController::class, 'getMyWaitingStatus']);
    Route::post('/waiting/set', [BusController::class, 'setWaitingStatus']);
    Route::post('/waiting/cancel', [BusController::class, 'cancelWaitingStatus']);
    Route::post('/passenger/board', [BusController::class, 'autoBoard']);
    Route::post('/passenger/depart', [BusController::class, 'autoDepart']);
    Route::post('/lost-and-found/create', [LostAndFoundController::class, 'create']);
    Route::match(['get', 'post'], '/lost-and-found/my-reports', [LostAndFoundController::class, 'myReports']);

    // Admin routes
    Route::get('/admin/dashboard-stats', [AdminController::class, 'getDashboardStats']);
    Route::get('/admin/staff', [AdminController::class, 'listStaff']);
    Route::post('/admin/staff', [AdminController::class, 'manageStaff']);
    Route::get('/admin/buses', [AdminController::class, 'listBuses']);
    Route::post('/admin/buses', [AdminController::class, 'manageBuses']);
    Route::get('/admin/stops', [AdminController::class, 'listStops']);
    Route::post('/admin/stops', [AdminController::class, 'manageStops']);
    Route::get('/admin/schedules', [AdminController::class, 'listSchedules']);
    Route::post('/admin/schedules', [AdminController::class, 'manageSchedules']);
    Route::get('/admin/feedbacks', [AdminController::class, 'listFeedbacks']);
    Route::post('/admin/feedbacks/delete', [AdminController::class, 'deleteFeedback']);
    Route::get('/admin/analytics', [AdminController::class, 'getAnalytics']);
    Route::get('/admin/active-buses', [AdminController::class, 'listActiveBuses']);
    Route::post('/admin/active-buses/stop', [AdminController::class, 'stopActiveBus']);
    Route::get('/admin/waiting-passengers', [AdminController::class, 'listWaitingPassengers']);
    Route::post('/admin/waiting-passengers', [AdminController::class, 'manageWaitingPassengers']);
    Route::match(['get', 'post'], '/admin/profile', [AdminController::class, 'updateProfile']);
    Route::post('/admin/ai/train', [AdminController::class, 'trainAiModel']);
    Route::get('/admin/ai/stats', [AdminController::class, 'getAiStats']);
    
    // Receipt Config
    Route::get('/admin/receipt-config', [AdminController::class, 'getReceiptConfig']);
    Route::post('/admin/receipt-config', [AdminController::class, 'saveReceiptConfig']);
    
    // Summary Config & Operations
    Route::get('/admin/summary-config', [AdminController::class, 'getSummaryConfig']);
    Route::post('/admin/summary-config', [AdminController::class, 'saveSummaryConfig']);
    Route::get('/admin/operations/{id}/summary', [AdminController::class, 'getOperationSummary']);
    
    // Missing Admin Modules
    Route::get('/admin/fares', [AdminController::class, 'listFares']);
    Route::post('/admin/fares', [AdminController::class, 'manageFares']);
    Route::get('/admin/lost-and-found', [AdminController::class, 'listLostAndFound']);
    Route::post('/admin/lost-and-found', [AdminController::class, 'manageLostAndFound']);
    Route::get('/admin/reports', [AdminController::class, 'listReports']);
    Route::post('/admin/reports', [AdminController::class, 'manageReports']);

    // Conductor routes
    Route::match(['get', 'post'], '/conductor/status', [ConductorController::class, 'getStatus']);
    Route::post('/conductor/claim', [ConductorController::class, 'claimBus']);
    Route::get('/conductor/buses', [ConductorController::class, 'getBuses']);
    Route::post('/conductor/start', [ConductorController::class, 'start']);
    Route::post('/conductor/update-location', [ConductorController::class, 'updateLocation']);
    Route::post('/conductor/log-passenger-event', [ConductorController::class, 'logPassengerEvent']);
    Route::post('/conductor/stop', [ConductorController::class, 'stop']);
    Route::match(['get', 'post'], '/conductor/profile', [ConductorController::class, 'updateProfile']);
    Route::get('/conductor/waiting-passengers', [ConductorController::class, 'getWaitingPassengers']);
    Route::get('/conductor/history', [ConductorController::class, 'getHistory']);
    Route::get('/conductor/receipt-config', [ConductorController::class, 'getReceiptConfig']);
    Route::post('/conductor/print-ticket', [ConductorController::class, 'printTicket']);
    Route::get('/conductor/operations/{id}/summary', [ConductorController::class, 'getOperationSummary']);

    // Passenger profile routes
    Route::match(['get', 'post'], '/passenger/profile/account-settings', [ProfileController::class, 'updateAccountSettings']);
    Route::get('/passenger/profile/login-activity', [ProfileController::class, 'getLoginActivity']);
    Route::match(['get', 'post'], '/passenger/profile/change-password', [ProfileController::class, 'changePassword']);
    Route::post('/passenger/profile/update-phone', [ProfileController::class, 'updatePhone']);
    Route::post('/profile/update-phone', [ProfileController::class, 'updatePhone']);
    Route::post('/passenger/profile/delete-account', [ProfileController::class, 'deleteAccount']);
    Route::post('/passenger/report/submit', [ProfileController::class, 'submitReport']);
});
