<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentFolderController;
use App\Http\Controllers\DocumentReferenceController;
use App\Http\Controllers\DocumentReviewController;
use App\Http\Controllers\Master\DepartmentController;
use App\Http\Controllers\Master\IsoStandardClauseController;
use App\Http\Controllers\Master\IsoStandardController;
use App\Http\Controllers\Master\IsoStandardFolderController;
use App\Http\Controllers\Master\OrganizationController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectClauseAssessmentController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectFolderController;
use App\Http\Controllers\ProjectGoogleDriveController;
use App\Http\Middleware\EnsureConsultantAdmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public Legal Pages (Required for Google OAuth verification)
Route::view('/privacy-policy', 'legal.privacy-policy')->name('legal.privacy');
Route::view('/terms-of-service', 'legal.terms-of-service')->name('legal.terms');

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::post('/quick-login/{userId}', [AuthController::class, 'quickLogin'])->name('quick-login');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', function () {
        $user = Auth::user();
        if ($user && $user->isDepartmentPic()) {
            return redirect()->route('my-folders.index');
        }

        return redirect()->route('projects.index');
    })->name('dashboard');

    // Projects (Consultant & Organization Admins)
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::put('/projects/{project}/members', [ProjectController::class, 'syncMembers'])->name('projects.members.sync');
    Route::get('/projects/{project}/clauses/export', [ProjectController::class, 'exportClauseMatrix'])->name('projects.clauses.export');
    Route::put('/projects/{project}/clauses/{clause}/assessment', [ProjectClauseAssessmentController::class, 'update'])->name('projects.clauses.assessment.update');

    // Project Google Drive OAuth Connection (Consultant & Organization Admins)
    Route::get('/projects/{project}/google-drive/connect', [ProjectGoogleDriveController::class, 'connect'])->name('projects.google-drive.connect');
    Route::get('/google-drive/callback', [ProjectGoogleDriveController::class, 'callback'])->name('google-drive.callback');
    Route::delete('/projects/{project}/google-drive/disconnect', [ProjectGoogleDriveController::class, 'disconnect'])->name('projects.google-drive.disconnect');

    // Project Folder Configuration (Consultant Admin)
    Route::get('/projects/{project}/folders', [ProjectFolderController::class, 'index'])->name('projects.folders.index');
    Route::post('/projects/{project}/standard-folders', [ProjectFolderController::class, 'addOptional'])->name('projects.standard-folders.store');
    Route::post('/projects/{project}/custom-folders', [ProjectFolderController::class, 'createCustom'])->name('projects.custom-folders.store');

    // Department PIC Assigned Folders & Documents
    Route::get('/my-tasks', [DashboardController::class, 'myTasks'])->name('my-tasks.index');
    Route::get('/my-folders', [DepartmentFolderController::class, 'index'])->name('my-folders.index');
    Route::get('/department-folders/{assignment}', [DepartmentFolderController::class, 'show'])->name('department-folders.show');

    // Readiness Recap Dashboard (Consultant & Organization Admins)
    Route::get('/readiness', [DashboardController::class, 'readiness'])->name('readiness.index');
    Route::get('/readiness/export', [DashboardController::class, 'exportReadiness'])->name('readiness.export');
    Route::post('/readiness/{project}/remind/{department}', [DashboardController::class, 'remindDepartment'])->name('readiness.remind');

    // In-App Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Document References (Google Drive links)
    Route::post('/department-folders/{assignment}/documents', [DocumentReferenceController::class, 'store'])->name('documents.store');
    Route::put('/documents/{document}', [DocumentReferenceController::class, 'update'])->name('documents.update');
    Route::delete('/documents/{document}', [DocumentReferenceController::class, 'destroy'])->name('documents.destroy');

    // Document Review & Resubmission
    Route::post('/documents/{document}/review', [DocumentReviewController::class, 'review'])->name('documents.review');
    Route::post('/documents/{document}/resubmit', [DocumentReviewController::class, 'resubmit'])->name('documents.resubmit');

    // Audit & Activity Logs (Consultant & Organization Admins)
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

    // MASTER DATA (Exclusively for Consultant Admin)
    Route::middleware(EnsureConsultantAdmin::class)->prefix('master')->name('master.')->group(function () {
        // Master Organisasi
        Route::get('/organizations', [OrganizationController::class, 'index'])->name('organizations.index');
        Route::post('/organizations', [OrganizationController::class, 'store'])->name('organizations.store');
        Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])->name('organizations.show');
        Route::put('/organizations/{organization}', [OrganizationController::class, 'update'])->name('organizations.update');
        Route::delete('/organizations/{organization}', [OrganizationController::class, 'destroy'])->name('organizations.destroy');

        // Master Departemen (Scoped under Organization)
        Route::post('/organizations/{organization}/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');

        // Master Standar ISO
        Route::get('/iso-standards', [IsoStandardController::class, 'index'])->name('iso-standards.index');
        Route::post('/iso-standards', [IsoStandardController::class, 'store'])->name('iso-standards.store');
        Route::get('/iso-standards/{standard}', [IsoStandardController::class, 'show'])->name('iso-standards.show');
        Route::put('/iso-standards/{standard}', [IsoStandardController::class, 'update'])->name('iso-standards.update');
        Route::delete('/iso-standards/{standard}', [IsoStandardController::class, 'destroy'])->name('iso-standards.destroy');

        // Master Template Folder Standar (Scoped under ISO Standard)
        Route::post('/iso-standards/{standard}/folders', [IsoStandardFolderController::class, 'store'])->name('iso-standard-folders.store');
        Route::put('/iso-standard-folders/{folder}', [IsoStandardFolderController::class, 'update'])->name('iso-standard-folders.update');
        Route::delete('/iso-standard-folders/{folder}', [IsoStandardFolderController::class, 'destroy'])->name('iso-standard-folders.destroy');

        // Master Klausul ISO (Scoped under ISO Standard)
        Route::post('/iso-standards/{standard}/clauses', [IsoStandardClauseController::class, 'store'])->name('iso-standard-clauses.store');
        Route::put('/iso-standard-clauses/{clause}', [IsoStandardClauseController::class, 'update'])->name('iso-standard-clauses.update');
        Route::delete('/iso-standard-clauses/{clause}', [IsoStandardClauseController::class, 'destroy'])->name('iso-standard-clauses.destroy');

        // Master Pengguna / Users
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
