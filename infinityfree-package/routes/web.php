<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\EmailVerificationController;

Route::get('/', [PortalController::class,'home'])->name('home');
Route::middleware('guest')->group(function(){
    Route::post('/login',[PortalController::class,'login'])->name('login');
    Route::post('/register',[PortalController::class,'register'])->name('register');
});
Route::middleware('auth')->group(function(){
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
    Route::post('/logout',[PortalController::class,'logout'])->name('logout');
});
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware('throttle:10,1')->name('verification.verify');
Route::get('/email/verified', [EmailVerificationController::class, 'success'])->name('verification.success');
Route::middleware(['auth', 'student.verified'])->group(function(){
    Route::get('/dashboard',[PortalController::class,'dashboard']);
    Route::post('/notifications/{portalNotice}/read',[PortalController::class,'markNoticeRead'])->name('notifications.read');
    Route::get('/dashboard/admin-activity',[PortalController::class,'adminActivity']);
    Route::post('/admission-form',[PortalController::class,'saveForm']);
    Route::post('/requirements',[PortalController::class,'upload']);
    Route::post('/requirements/{requirement}/review',[PortalController::class,'reviewDocument']);
    Route::get('/requirements/{requirement}/download',[PortalController::class,'downloadDocument']);
    Route::get('/requirements/{requirement}/preview',[PortalController::class,'previewRequirement']);
    Route::get('/applicants/{applicant}/profile-photo',[PortalController::class,'profilePhoto']);
    Route::post('/permits',[PortalController::class,'requestPermit']);
    Route::post('/permits/{permit}/review',[PortalController::class,'reviewPermit']);
    Route::post('/applicants/{applicant}/exam-completed',[PortalController::class,'completed']);
    Route::post('/applicants/{applicant}/result',[PortalController::class,'result']);
    Route::post('/applicants/{applicant}/decision',[PortalController::class,'decision']);
    Route::get('/reports/summary',[PortalController::class,'summaryReport']);
    Route::get('/reports/export',[PortalController::class,'export']);
});
