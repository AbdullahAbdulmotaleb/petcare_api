<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\V1\AdoptionController;
use App\Http\Controllers\API\V1\BookmarkController;
use App\Http\Controllers\API\V1\ClinicController;
use App\Http\Controllers\API\V1\ConversationController;
use App\Http\Controllers\API\V1\MessageController;
use App\Http\Controllers\API\V1\NotificationController;
use App\Http\Controllers\API\V1\PetController;
use App\Http\Controllers\API\V1\ReportController;
use App\Http\Controllers\API\V1\ShelterController;
use App\Http\Controllers\API\V1\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('login', [AuthController::class, 'login'])->name('auth.login');

    // Email verification routes (verification link is public)
    Route::get('email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->name('verification.verify');
});

// Public clinic routes (read-only)
//Route::apiResource('clinics', ClinicController::class)->only(['index', 'show']);
Route::get('clinics', [ClinicController::class, 'index'])->name('clinics.index');
Route::get('clinics/{clinic}', [ClinicController::class, 'show'])->name('clinic.show');

// Public adoption routes (read-only)
// Public list of approved adoptions
Route::get('adoptions', [AdoptionController::class, 'index'])
    ->name('adoptions.index');

// Public show
Route::get('adoptions/{adoption}', [AdoptionController::class, 'show'])
    ->name('adoptions.show');
//public/reports
Route::get('reports', [ReportController::class, 'index'])
    ->name('reports.index');

Route::get('reports/{report}', [ReportController::class, 'show'])
    ->name('reports.show');

//public/shelters
Route::get('shelters', [ShelterController::class, 'index'])
    ->name('shelters.index');

Route::get('shelters/{shelter}', [ShelterController::class, 'show'])
    ->name('shelters.show');

Route::middleware('auth:sanctum')->group(function () {

    // Resend verification email (requires auth token from registration)
    Route::post('auth/email/resend', [AuthController::class, 'resendVerificationEmail'])
        ->name('verification.resend');

    //BookMarks
    Route::get('bookmarks', [BookmarkController::class, 'index']);
    Route::get('bookmarks/{bookmark}', [BookmarkController::class, 'show']);
    Route::post('bookmarks', [BookmarkController::class, 'store']);
    Route::delete('bookmarks/{bookmark}', [BookmarkController::class, 'destroy']);

    // Admin user management
    Route::post('admin/users', [UserController::class, 'storeByAdmin'])
        ->name('admin.users.store');

    // Admin/Moderator generic list routes (for moderation filtering)
    Route::get('admin/shelters', [ShelterController::class, 'index']);
    Route::get('admin/reports', [ReportController::class, 'index']);
    Route::get('admin/adoptions', [AdoptionController::class, 'index']);
    Route::get('admin/clinics', [ClinicController::class, 'index']);

    /* Route::post('admin/users', [UserController::class, 'storeByAdmin'])
        ->name('admin.users.store'); */

    Route::patch('users/{user}/lock', [UserController::class, 'lock'])
        ->name('users.lock');

    Route::patch('users/{user}/unlock', [UserController::class, 'unlock'])
        ->name('users.unlock');

    Route::apiResource('pets', PetController::class);


    Route::apiResource('users', UserController::class);
    Route::put('users/{user}', [UserController::class, 'update']);

    // Restore a soft-deleted user
    Route::put('users/{user}/restore', [UserController::class, 'restore'])
        ->name('users.restore');

    // Permanently delete a user (force delete)
    Route::delete('users/{user}/force-delete', [UserController::class, 'forceDelete'])
        ->name('users.force-delete');

    // Clinics (authenticated: create/update/delete)
    Route::apiResource('clinics', ClinicController::class)->except(['index', 'show']);


    // Restore a soft-deleted clinic
    Route::put('clinics/{clinic}/restore', [ClinicController::class, 'restore'])
        ->name('clinics.restore');

    // Permanently delete a clinic (force delete)
    Route::delete('clinics/{clinic}/force-delete', [ClinicController::class, 'forceDelete'])
        ->name('clinics.force-delete');

    Route::patch('clinics/{clinic}/moderate', [ClinicController::class, 'moderate'])
        ->name('clinics.moderate');
    Route::get('moderation/clinics/pending', [ClinicController::class, 'pending'])
        ->name('clinics.pending');

    // Get user's own clinics (all statuses)
    Route::get('my-clinics', [ClinicController::class, 'myClinics'])
        ->name('clinics.my');



    // Two-factor authentication routes
    Route::prefix('two-factor')->group(function () {
        Route::post('enable', [AuthController::class, 'enableTwoFactor'])
            ->name('two-factor.enable');
        Route::post('disable', [AuthController::class, 'disableTwoFactor'])
            ->name('two-factor.disable');
        Route::post('verify', [AuthController::class, 'verifyTwoFactor'])
            ->name('two-factor.verify');
        Route::get('status', [AuthController::class, 'twoFactorStatus'])
            ->name('two-factor.status');
    });


    // Authenticated adoption routes (update, destroy)
    Route::apiResource('adoptions', AdoptionController::class)->except(['index', 'show']);
    // Nested resource for creating an adoption for a specific pet
    // This will call AdoptionController@store(Pet $pet, ...)
    Route::apiResource('pets.adoptions', AdoptionController::class)->only(['store']);

    // Moderation (approve / reject / escalate)
    Route::patch('adoptions/{adoption}/moderate', [AdoptionController::class, 'moderate'])
        ->name('adoptions.moderate');

    // Restore soft-deleted adoption
    Route::post('adoptions/{adoption}/restore', [AdoptionController::class, 'restore'])
        ->name('adoptions.restore');

    // Permanently delete adoption
    Route::delete('adoptions/{adoption}/force-delete', [AdoptionController::class, 'forceDelete'])
        ->name('adoptions.force-delete');

    Route::get('moderation/adoptions/pending', [AdoptionController::class, 'pending'])
        ->name('adoptions.pending');
    
    // Get user's own adoptions (all statuses)
    Route::get('my-adoptions', [AdoptionController::class, 'myAdoptions'])
        ->name('adoptions.my');

    //Reports
    Route::apiResource('reports', ReportController::class)->except(['index', 'show']);

    // Restore a soft-deleted report
    Route::put('reports/{report}/restore', [ReportController::class, 'restore'])
        ->name('reports.restore');

    // Permanently delete a report (force delete)
    Route::delete('reports/{report}/force-delete', [ReportController::class, 'forceDelete'])
        ->name('reports.force-delete');

    // Moderate a report
    Route::patch('reports/{report}/moderate', [ReportController::class, 'moderate'])
        ->name('reports.moderate');

    // Get pending reports (for moderation queue) - using different path to avoid conflict
    Route::get('moderation/reports/pending', [ReportController::class, 'pending'])
        ->name('reports.pending');
    
    // Get user's own reports (all statuses)
    Route::get('my-reports', [ReportController::class, 'myReports'])
        ->name('reports.my');

    //Shelter
    Route::get('moderation/shelters/pending', [ShelterController::class, 'pending'])
        ->name('shelters.pending');

    // Get user's own shelters (all statuses)
    Route::get('my-shelters', [ShelterController::class, 'myShelters'])
        ->name('shelters.my');

    Route::apiResource('shelters', ShelterController::class)->except(['index', 'show']);


    // Restore a soft-deleted shelter
    Route::put('shelters/{shelter}/restore', [ShelterController::class, 'restore'])
        ->name('shelters.restore');

    // Permanently delete a shelter (force delete)
    Route::delete('shelters/{shelter}/force-delete', [ShelterController::class, 'forceDelete'])
        ->name('shelters.force-delete');

    // Moderate a shelter
    Route::patch('shelters/{shelter}/moderate', [ShelterController::class, 'moderate'])
        ->name('shelters.moderate');

    // Conversations
    Route::get('conversations', [ConversationController::class, 'index']);
    Route::post('conversations', [ConversationController::class, 'store']); // create direct conversation
    Route::patch('conversations/{conversation}/read', [ConversationController::class, 'markAsRead']);

    // Messages
    Route::get('conversations/{conversation}/messages', [MessageController::class, 'index']);
    Route::post('conversations/{conversation}/messages', [MessageController::class, 'store']);
    Route::patch('messages/{message}/read', [MessageController::class, 'markRead']);

    //Notifications
    //Notifications
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::patch('notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::get('notifications/{id}', [NotificationController::class, 'show']);
    Route::patch('notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::patch('notifications/{id}', [NotificationController::class, 'update']);
    Route::delete('notifications/{id}', [NotificationController::class, 'destroy']);

    // Users
    Route::apiResource('users', UserController::class);

});


