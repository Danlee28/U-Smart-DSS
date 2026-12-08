<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ExternalDataController;

Route::get('/', [PortalController::class,'home'])->name('home');
Route::middleware('guest')->group(function(){
    Route::post('/login',[PortalController::class,'login'])->name('login');
    Route::post('/register',[PortalController::class,'register'])->name('register');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});
Route::middleware('auth')->group(function(){
    Route::post('/logout',[PortalController::class,'logout'])->name('logout');
});
Route::middleware(['auth'])->group(function(){
    Route::get('/dashboard',[PortalController::class,'dashboard'])->name('dashboard');
    Route::post('/notifications/{portalNotice}/read',[PortalController::class,'markNoticeRead'])->name('notifications.read');
    Route::get('/dashboard/admin-activity',[PortalController::class,'adminActivity']);
    Route::post('/admission-form',[PortalController::class,'saveForm']);
    Route::post('/requirements',[PortalController::class,'upload']);
    Route::post('/requirements/{requirement}/review',[PortalController::class,'reviewDocument']);
    Route::get('/requirements/{requirement}/download',[PortalController::class,'downloadDocument']);
    Route::get('/requirements/{requirement}/preview',[PortalController::class,'previewRequirement']);
    Route::get('/applicants/{applicant}/profile-photo',[PortalController::class,'profilePhoto'])->name('applicants.profile-photo');
    Route::get('/applicants/{applicant}/assessment-photo',[PortalController::class,'assessmentPhoto'])->name('applicants.assessment-photo');
    Route::post('/enrollment/assessment-photo',[PortalController::class,'uploadAssessmentPhoto'])->name('enrollment.assessment-photo');
    Route::post('/applicants/{applicant}/assessment-photo',[PortalController::class,'uploadAssessmentPhotoForApplicant'])->name('applicants.assessment-photo.upload');
    Route::post('/enrollment-records',[PortalController::class,'storeEnrollmentRecord'])->name('enrollment-records.store');
    Route::get('/enrollment-records/{record}/assessment-photo',[PortalController::class,'enrollmentRecordAssessmentPhoto'])->name('enrollment-records.assessment-photo');
    Route::post('/permits',[PortalController::class,'requestPermit']);
    Route::post('/permits/{permit}/review',[PortalController::class,'reviewPermit']);
    Route::post('/applicants/{applicant}/exam-completed',[PortalController::class,'completed']);
    Route::post('/applicants/{applicant}/result',[PortalController::class,'result']);
    Route::post('/applicants/{applicant}/decision',[PortalController::class,'decision']);
    Route::get('/reports/summary',[PortalController::class,'summaryReport']);
    Route::get('/reports/export',[PortalController::class,'export']);
});

Route::middleware(['auth'])->prefix('admission/dss/external-data')->name('admission.dss.external-data.')->group(function () {
    Route::get('/', [ExternalDataController::class, 'index'])->name('index');
    Route::put('/sources/{source}', [ExternalDataController::class, 'update'])->name('sources.update');
    Route::post('/sources/{source}/import', [ExternalDataController::class, 'importCsv'])->middleware('throttle:10,1')->name('sources.import');
    Route::post('/sources/{source}/sync', [ExternalDataController::class, 'synchronize'])->middleware('throttle:10,1')->name('sources.sync');
});
