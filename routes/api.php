<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ApiAuthController;

/*
| API base: /api   Header: Accept: application/json
| Logged in: Authorization: Bearer {token}
*/

//Auth API Start
Route::group(['prefix'=>'auth','middleware'=>['throttle:60,1']], function(){
    Route::get('/settings',[ApiAuthController::class,'settings']);
    Route::post('/login',[ApiAuthController::class,'login']);
    Route::post('/register',[ApiAuthController::class,'register']);
    Route::post('/verify-otp',[ApiAuthController::class,'verifyOtp']);
    Route::post('/resend-otp',[ApiAuthController::class,'resendOtp']);
    Route::post('/forgot-password',[ApiAuthController::class,'forgotPassword']);
    Route::post('/reset-password',[ApiAuthController::class,'resetPassword']);
    Route::post('/social/{provider}',[ApiAuthController::class,'social']);

    Route::group(['middleware'=>['auth:sanctum']], function(){
        Route::get('/user',[ApiAuthController::class,'user']);
        Route::post('/logout',[ApiAuthController::class,'logout']);
    });
});
//Auth API End
