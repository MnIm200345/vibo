<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRequestController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\GeocodeController;
use App\Http\Controllers\SocialController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

// Auth
Route::get('/login', fn () => response()->json(['message' => 'Unauthenticated.'], 401))->name('login');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-email-code', [AuthController::class, 'verifyEmailCode']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/mail/test', [AuthController::class, 'testMail']);

// Password Reset
Route::post('/password/forgot', [AuthController::class, 'forgotPassword']);
Route::post('/password/verify-code', [AuthController::class, 'verifyPasswordCode']);
Route::post('/password/reset', [AuthController::class, 'resetPassword']);

// Categories (public)
Route::get('/categories', [CategoryController::class, 'index']);

// Public event browsing
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);

// Public user details
Route::get('/users/{id}/public-profile', [ProfileController::class, 'publicProfile']);

// Public geocoding for event discovery/map
Route::get('/geocode/reverse', [GeocodeController::class, 'reverse']);
Route::get('/geocode/city', [GeocodeController::class, 'city']);
Route::get('/geocode/suggest/city', [GeocodeController::class, 'suggestCity']);

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Profile
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
    Route::delete('/profile/avatar', [ProfileController::class, 'deleteAvatar']);
    Route::delete('/profile', [ProfileController::class, 'destroy']);
    Route::get('/users/matching', [ProfileController::class, 'matching']);
    Route::post('/users/{id}/follow', [SocialController::class, 'follow']);
    Route::delete('/users/{id}/follow', [SocialController::class, 'unfollow']);
    Route::post('/users/{id}/contact-request', [SocialController::class, 'requestContact']);
    Route::delete('/users/{id}/contact', [SocialController::class, 'removeContact']);
    Route::post('/users/{id}/block', [SocialController::class, 'block']);
    Route::delete('/users/{id}/block', [SocialController::class, 'unblock']);
    Route::get('/contact-requests', [SocialController::class, 'contactRequests']);
    Route::post('/contact-requests/{id}/accept', [SocialController::class, 'acceptContact']);
    Route::post('/contact-requests/{id}/reject', [SocialController::class, 'rejectContact']);

    // Events
    Route::post('/events', [EventController::class, 'store']);
    Route::put('/events/{id}', [EventController::class, 'update']);
    Route::delete('/events/{id}', [EventController::class, 'destroy']);
    Route::post('/events/{id}/join', [EventController::class, 'join']);
    Route::post('/events/{id}/leave', [EventController::class, 'leave']);
    Route::get('/events/{id}/participants', [EventController::class, 'participants']);

    // Private Event Requests
    Route::post('/events/{id}/request', [EventRequestController::class, 'store']);
    Route::get('/events/{id}/requests', [EventRequestController::class, 'index']);
    Route::post('/event-requests/{id}/accept', [EventRequestController::class, 'accept']);
    Route::post('/event-requests/{id}/reject', [EventRequestController::class, 'reject']);

    // Address suggestions for event creation/editing
    Route::get('/geocode/suggest', [GeocodeController::class, 'suggest']);
    Route::get('/geocode/resolve', [GeocodeController::class, 'resolve']);
    Route::get('/geocode/suggest/street', [GeocodeController::class, 'suggestStreet']);
    Route::get('/geocode/suggest/house-number', [GeocodeController::class, 'suggestHouseNumber']);
    Route::get('/geocode/suggest/postal-code', [GeocodeController::class, 'suggestPostalCode']);

    // Chat
    Route::get('/events/{id}/messages', [ChatController::class, 'index']);
    Route::post('/events/{id}/messages', [ChatController::class, 'store']);
    Route::get('/private-conversations/{id}/messages', [ChatController::class, 'privateIndex']);
    Route::post('/private-conversations/{id}/messages', [ChatController::class, 'privateStore']);
    Route::get('/my-chats', [ChatController::class, 'myChats']);

});
