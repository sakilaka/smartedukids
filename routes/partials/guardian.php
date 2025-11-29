<?php

use App\Http\Controllers\Api\CalenderController;
use App\Http\Controllers\Api\ClassRoutineController;
use App\Http\Controllers\Api\ExamRoutineController;
use App\Http\Controllers\Api\LibController;
use App\Http\Controllers\Backend\Website\Gallery\SliderController;
use Illuminate\Support\Facades\Route;

Route::post('login', 'Guardian\Auth\LoginController@login');

/** forgot password **/
Route::post('send-otp', 'OTPController@sendOTP');
Route::post('check-otp', 'OTPController@checkOTP');
Route::post('forgot-password', 'StudentController@passwordChange');

Route::get('initial-data', 'LibController@index');
Route::get('content', 'HomeController@content');
Route::get('notices', 'HomeController@notices')->middleware('auth:guardianApi');

/** logged user can acces this routes **/
Route::group(['middleware' => 'auth:guardianApi', 'namespace' => 'Guardian'], function () {

    Route::post('delete-account', 'Auth\LoginController@deleteAccount');
    Route::post('logout', 'Auth\LoginController@logout');

    /** dashboard **/
    Route::get('get-notices', 'HomeController@getNotices');

    /** guardian && student **/
    Route::get('profile', 'GuardianController@profile');
    Route::post('profile/update', 'GuardianController@update');
    Route::post('change-password', 'GuardianController@passwordChange');

    /** student **/
    Route::get('students', 'StudentController@index');
    Route::post('switch-student', 'StudentController@switchStudent');
    Route::get('student/profile', 'StudentController@profile');
    Route::post('student/update', 'StudentController@update');

    /** fees && payments **/
    Route::get('fees', 'FeesController@index');
    Route::get('fees/dues', 'FeesController@duesFeesLists');
    Route::get('fees/tuitions', 'FeesController@tuitionFees');
    Route::get('fees/history', 'PaymentController@index');
    Route::post('fees/check-dependent-head', 'PaymentController@checkDependentHead');
    Route::post('fees/paynow', 'PaymentController@store');
    Route::post('fees/pay-invoice', 'PaymentController@payInvoice');
    Route::post('fees/view-invoice', 'PaymentController@invoice');


     /** Admit Card **/
    Route::get('get-exam-for-admit', 'StudentController@examListsForAdmit');
    Route::post('search-admit-card', 'StudentController@admitCard');
    Route::post('download-admit-card', 'StudentController@downloadAdmitCard');

    /** result **/
    Route::get('get-exam', 'ResultController@examLists');
    Route::post('search-result', 'ResultController@result');
    Route::post('download-marksheet', 'ResultController@downloadMarkSheet');
});

// Class Routine
Route::get('class', [ClassRoutineController::class, 'index'])->name('class.index');
Route::get('class/create', [ClassRoutineController::class, 'create'])->name('class.create');
Route::post('class', [ClassRoutineController::class, 'store'])->name('class.store');
Route::get('class/{class}', [ClassRoutineController::class, 'show'])->name('class.show');
Route::get('class/{class}/edit', [ClassRoutineController::class, 'edit'])->name('class.edit');
Route::put('class/{class}', [ClassRoutineController::class, 'update'])->name('class.update');
Route::delete('class/{class}', [ClassRoutineController::class, 'destroy'])->name('class.destroy');

// Class Routine
Route::get('examR', [ExamRoutineController::class, 'index'])->name('examR.index');
Route::get('examR/create', [ExamRoutineController::class, 'create'])->name('examR.create');
Route::post('examR', [ExamRoutineController::class, 'store'])->name('examR.store');
Route::get('examR/{examR}', [ExamRoutineController::class, 'show'])->name('examR.show');
Route::get('examR/{examR}/edit', [ExamRoutineController::class, 'edit'])->name('examR.edit');
Route::put('examR/{examR}', [ExamRoutineController::class, 'update'])->name('examR.update');
Route::delete('examR/{examR}', [ExamRoutineController::class, 'destroy'])->name('examR.destroy');

// Calender
Route::get('calender', [CalenderController::class, 'index'])->name('calender.index');
Route::get('calender/create', [CalenderController::class, 'create'])->name('calender.create');
Route::post('calender', [CalenderController::class, 'store'])->name('calender.store');
Route::get('calender/{calender}', [CalenderController::class, 'show'])->name('calender.show');
Route::get('calender/{calender}/edit', [CalenderController::class, 'edit'])->name('calender.edit');
Route::put('calender/{calender}', [CalenderController::class, 'update'])->name('calender.update');
Route::delete('calender/{calender}', [CalenderController::class, 'destroy'])->name('calender.destroy');

// Slider
Route::get('slider', [SliderController::class, 'index'])->name('slider.index');
Route::get('slider/create', [SliderController::class, 'create'])->name('slider.create');
Route::post('slider', [SliderController::class, 'store'])->name('slider.store');
Route::get('slider/{slider}', [SliderController::class, 'show'])->name('slider.show');
Route::get('slider/{slider}/edit', [SliderController::class, 'edit'])->name('slider.edit');
Route::put('slider/{slider}', [SliderController::class, 'update'])->name('slider.update');
Route::delete('slider/{slider}', [SliderController::class, 'destroy'])->name('slider.destroy');


// Route::get('mobile-app-version', 'Api\LibController@mobileAppVersion');
Route::get('mobile-app-version', [LibController::class, 'mobileAppVersion']);
