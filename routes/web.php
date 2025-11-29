<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::view('/', 'layouts.frontend_app');

/**-------------------------------------------------
 ** PAYMENT WITH SSL & SPAY
 ** ---------------------------------------------**/
Route::namespace('PaymentGateway')->group(function () {
    Route::post('/success-from-ssl', 'SslCommerzController@success');
    Route::post('/failed-from-ssl', 'SslCommerzController@failed');
    Route::post('/cancel-from-ssl', 'SslCommerzController@cancel');
    Route::post('/ipn', 'SslCommerzController@ipn');

    // SPAY
    Route::get('/success-from-spay', 'ShurjoPayController@success');
    Route::get('/cancel-from-spay', 'ShurjoPayController@cancel');
    Route::get('/ipn-from-spay', 'ShurjoPayController@ipn');
});

Route::view('/ssl-response', 'layouts.ssl_response');

// AUTH VERIFY FALSE
Auth::routes(['verify' => false]);

// FOR STORAGE LINKED IN PUBLIC FOLDER
Route::get('/sym', function () {
    File::link(storage_path('app/public'), public_path('storage'));
    return response()->json(['message' => 'Link Create Successfully!'], 200);
});

Route::get('/storage-link', function () {
    Artisan::call('storage:link');
    return response()->json(['message' => 'Link Create Successfully!'], 200);
});

// CACHE CLEAR
Route::get('/clear', function () {
    Artisan::call('optimize:clear');
    Artisan::call('cache:clear');
    Artisan::call('route:clear');
    Artisan::call('config:clear');
    Artisan::call('view:clear');
    Artisan::call('event:clear');

    return response()->json(['message' => 'All Laravel caches cleared successfully!'], 200);
});
