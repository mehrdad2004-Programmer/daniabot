<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ChatBot\ChatBotController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BaleBot\BaleBotController;
use App\Http\Controllers\OTP\OTPController;
use App\Http\Controllers\ZarinPalController\ZarinPalController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::prefix("chatbot")->group(function(){
    Route::prefix("bale")->group(function(){
        Route::post("sendMessage", [BaleBotController::class, "sendMessage"]);
        Route::get("setWebHook", [BaleBotController::class, "setWebHook"]);
    });
    Route::post("sendMessage", [ChatBotController::class, "sendMessage"]);
    Route::get("getModels", [ChatBotController::class, "getModels"]);
    Route::post("getImage", [ChatBotController::class, "generateImage"]);
    Route::post("saveHistory", [ChatBotController::class, "saveHistory"]);
    Route::get("getHistory", [ChatBotController::class, "getHistory"]);
});

Route::prefix("sms")->group(function(){
    Route::post("sendOTP", [OTPController::class, "sendMessage"]);
    Route::get("checkOTP", [OTPController::class, "checkOTP"]);
});

Route::prefix("payment")->group(function(){
    Route::get("pay", [ZarinPalController::class, "pay"]);
    Route::get("verify", [ZarinPalController::class, "check_payment"]);
    Route::get("getHistory", [ZarinPalController::class, "getHistory"]);
});


Route::prefix("users")->group(function(){
    Route::post("register", [AuthController::class, "register"]);
    Route::patch("update", [AuthController::class, "updateUser"]);
    Route::post("login", [AuthController::class, "login"]);
    Route::get("logout", [AuthController::class, "logout"]);
    Route::get("activePlans", [ChatBotController::class, "getActivePlans"]);
    Route::get("plans", [ChatBotController::class, "getPlans"]);
});
