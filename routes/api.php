<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CanteenController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CouncilController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\JobVacancyController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NewspaperController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SportController;
use App\Http\Controllers\SportTypeController;
use App\Http\Controllers\StoryController;
use App\Http\Controllers\SubdivisionController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\UserController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::post('/forgot-password', [AuthController::class, 'sendCode']);
Route::post('/verify-otp', [AuthController::class, 'verifyCode']);

Route::get('/stories', [StoryController::class, 'index']);
Route::get('/stories/{story}', [StoryController::class, 'show']);
Route::get('subdivisions', [SubdivisionController::class, 'index']);
Route::get('/documents/{document}/download', [DocumentController::class, 'download']); 
Route::get('/discounts/{discount}/download', [DiscountController::class, 'download']); 

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::get('/user/profile', [UserController::class, 'profile']);
    Route::put('/user/profile', [UserController::class, 'updateProfile']);

    Route::get('/news', [NewsController::class, 'getNews']);
    Route::get('/news/{id}', [NewsController::class, 'show'])->name('news.show');
    Route::post('news/{id}/like', [NewsController::class, 'like'])->name('news.like');
    Route::post('news/{id}/unlike', [NewsController::class, 'unlike'])->name('news.unlike');
    Route::get('tags', [NewsController::class, 'getTags']);

    Route::get('/chats', [ChatController::class, 'index']);
    Route::post('/chats/start', [ChatController::class, 'startChat']);
    Route::post('/chats/{chat}/messages', [ChatController::class, 'sendMessage']);
    Route::get('/chats/{chat}/messages', [ChatController::class, 'getMessages']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/appeal-responses', [NotificationController::class, 'appealResponses']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

    Route::get('/surveys', [SurveyController::class, 'index']);
    Route::get('/surveys/{survey}', [SurveyController::class, 'show']);
    Route::post('/survey-results', [SurveyController::class, 'storeResult']);
    Route::get('/documents', [DocumentController::class, 'index']); 
    Route::get('/discounts', [DiscountController::class, 'index']); 

    Route::get('/gallery', [GalleryController::class, 'index']);
    Route::get('/gallery/{id}', [GalleryController::class, 'show']);

    Route::prefix('newspapers')->group(function () {
        Route::get('/', [NewspaperController::class, 'index']);
        Route::get('/{id}', [NewspaperController::class, 'show']);
        Route::get('/{id}/download', [NewspaperController::class, 'download']);
    });

    Route::get('/discounts', [DiscountController::class, 'index']);

    Route::prefix('vacancies')->group(function () {
        Route::get('/', [JobVacancyController::class, 'index']);
        Route::get('/{id}', [JobVacancyController::class, 'show']);
        Route::post('/respond', [JobVacancyController::class, 'response']);
    });

    Route::prefix('council')->group(function () {
        Route::get('/members', [CouncilController::class, 'members']); 
        Route::get('/plans', [CouncilController::class, 'plans']);
    });

    Route::get('/canteen/menus', [CanteenController::class, 'index']);
});