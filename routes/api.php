<?php

use App\Http\Controllers\WeatherController;
use App\Http\Controllers\IntegrationStubController;
use App\Http\Controllers\SosController;
use App\Http\Controllers\BriefingController;
use App\Http\Controllers\ActivationController;
use App\Http\Controllers\AccommodationController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\CompanyController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CanteenController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CouncilController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentSectionController;
use App\Http\Controllers\EmployeeRequestController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\JobVacancyController;
use App\Http\Controllers\LaborProtectionSectionController;
use App\Http\Controllers\MedicalCenterController;
use App\Http\Controllers\MedicalServiceController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NewspaperController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\MapObjectController;
use App\Http\Controllers\MedicalExamController;
use App\Http\Controllers\PpeController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\StoryController;
use App\Http\Controllers\SubdivisionController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\ScannerController;
use App\Http\Controllers\TerminalController;
use App\Http\Controllers\UserBirthdayController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ShiftCheckInController;
use App\Http\Controllers\WorkScheduleController;
use App\Http\Middleware\AuthenticateScanner;
use App\Http\Middleware\AuthenticateTerminal;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::post('/forgot-password', [AuthController::class, 'sendCode'])->middleware('throttle:otp-send');
Route::post('/verify-otp', [AuthController::class, 'verifyCode'])->middleware('throttle:otp-verify');

Route::get('/social/{slug}', [DocumentSectionController::class, 'show'])->middleware('section:social');
Route::get('/about/{slug}', [DocumentSectionController::class, 'show']);
Route::get('/food/{slug}', [DocumentSectionController::class, 'show'])->middleware('section:social');

Route::get('/stories', [StoryController::class, 'index'])->middleware('section:news');
Route::get('/stories/{story}', [StoryController::class, 'show'])->middleware('section:news');
Route::get('subdivisions', [SubdivisionController::class, 'index']);
Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->middleware('section:documentation'); 
Route::get('/accommodation-cleaning', [AccommodationController::class, 'index'])->middleware('section:social');
Route::get('medical-center',        [MedicalCenterController::class, 'show'])->middleware('section:social');
// Вход по табельному номеру или ИИН, SMS и PIN (раздел 6 ТЗ)
Route::post('/activation/start', [ActivationController::class, 'start'])->middleware('throttle:activation-start');
Route::post('/activation/confirm', [ActivationController::class, 'confirm'])->middleware('throttle:activation-check');
Route::post('/pin-login', [ActivationController::class, 'pinLogin'])->middleware('throttle:activation-check');

// Планшеты на КПП и в столовой: свой вход, отдельный от сотрудников
Route::post('/terminal/activate', [TerminalController::class, 'activate'])->middleware('throttle:terminal-activate');
Route::middleware(AuthenticateTerminal::class)->group(function () {
    Route::get('/terminal/sync', [TerminalController::class, 'sync'])->middleware('cache.headers:private;etag');
    Route::post('/terminal/events', [TerminalController::class, 'events']);
    Route::post('/terminal/kiosk', [TerminalController::class, 'kiosk']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/sos', [SosController::class, 'store'])->middleware('throttle:30,1');
    Route::get('/sos/{sos}', [SosController::class, 'show']);
    // До подключения систем заказчика: демо-данные и push без отправки
    Route::get('/payslips', [IntegrationStubController::class, 'payslips'])->middleware('section:payroll');
    Route::get('/leave-balance', [IntegrationStubController::class, 'leaveBalance'])->middleware('section:payroll');
    Route::get('/edo/documents', [IntegrationStubController::class, 'documents'])->middleware('section:edo');
    Route::post('/edo/documents/{id}/acknowledge', [IntegrationStubController::class, 'acknowledge'])->middleware('section:edo');
    Route::post('/push-token', [IntegrationStubController::class, 'savePushToken']);
    Route::delete('/push-token', [IntegrationStubController::class, 'deletePushToken']);
    Route::get('/weather', [WeatherController::class, 'index']);
    Route::get('/briefings', [BriefingController::class, 'index']);
    Route::post('/briefings/{briefing}/complete', [BriefingController::class, 'complete']);
    Route::get('/work-schedule', [WorkScheduleController::class, 'show'])->middleware('section:work_schedule');
    Route::get('/shift-check-ins', [ShiftCheckInController::class, 'index']);
    Route::post('/shift-check-ins', [ShiftCheckInController::class, 'store'])->middleware('throttle:30,1');
    Route::get('/ppe', [PpeController::class, 'index']);
    Route::get('/medical-exam', [MedicalExamController::class, 'show']);
    Route::get('/map-objects', [MapObjectController::class, 'index'])->middleware('section:map_objects');
    Route::get('/production', [ProductionController::class, 'index'])->middleware('section:production');
    Route::get('/courses', [CourseController::class, 'index'])->middleware('section:courses');
    Route::get('/courses/{id}/file', [CourseController::class, 'file'])->whereNumber('id')->middleware('section:courses');
    Route::post('/courses/{id}/attempts', [CourseController::class, 'attempt'])->whereNumber('id')->middleware('section:courses');
    Route::post('/qr-codes', [QrCodeController::class, 'issue']);
    // Сканер в приложении: доступ выдают в админке, «Терминалы»
    Route::get('/scanner', [ScannerController::class, 'index']);
    Route::get('/scanner/{terminal}/sync', [TerminalController::class, 'sync'])->whereNumber('terminal')
        ->middleware([AuthenticateScanner::class, 'cache.headers:private;etag']);
    Route::post('/scanner/{terminal}/events', [TerminalController::class, 'events'])->whereNumber('terminal')
        ->middleware(AuthenticateScanner::class . ':queue');
    Route::get('/requests', [EmployeeRequestController::class, 'index'])->middleware('section:requests');
    Route::post('/requests', [EmployeeRequestController::class, 'store'])->middleware('section:requests');
    Route::post('/requests/{id}/cancel', [EmployeeRequestController::class, 'cancel'])->whereNumber('id')->middleware('section:requests');
    Route::post('/requests/{id}/decision', [EmployeeRequestController::class, 'decide'])->whereNumber('id')->middleware('section:requests');
    Route::get('/birthdays/today/list', [UserBirthdayController::class, 'list']);
    Route::get('/birthdays/today', [UserBirthdayController::class, 'today']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::get('/user/profile', [UserController::class, 'profile']);
    Route::put('/user/profile', [UserController::class, 'updateProfile']);
    // Какие разделы закрыты роли сотрудника. Сами разделы проверяет section:...
    Route::get('/user/sections', [UserController::class, 'sections']);

    Route::get('/news', [NewsController::class, 'getNews'])->middleware('section:news');
    Route::get('/news/{id}', [NewsController::class, 'show'])->name('news.show')->middleware('section:news');
    Route::post('news/{id}/like-toggle', [NewsController::class, 'toggleLike'])->middleware('section:news');
    Route::get('tags', [NewsController::class, 'getTags'])->middleware('section:news');

    Route::get('/chats', [ChatController::class,'index']);
    Route::get('/support',[ChatController::class,'support']);
    Route::get('/chats/news',[ChatController::class,'news'])->middleware('section:news');
    Route::post('/support/message',[ChatController::class,'storeSupport']);
    Route::get('/notifications', [NotificationController::class, 'index']);

    Route::get('/surveys', [SurveyController::class,'index'])->middleware('section:surveys');
    Route::get('/surveys/{id}', [SurveyController::class,'show'])->middleware('section:surveys');
    Route::post('/surveys/answers', [SurveyController::class,'storeAnswers'])->middleware('section:surveys');
    Route::get('/documents', [DocumentController::class, 'index'])->middleware('section:documentation'); 

    Route::get('/gallery', [GalleryController::class, 'index'])->middleware('section:gallery');
    Route::get('/gallery/{id}', [GalleryController::class, 'show'])->middleware('section:gallery');

    Route::prefix('newspapers')->middleware('section:newspaper')->group(function () {
        Route::get('/', [NewspaperController::class, 'index']);
        Route::get('/{id}', [NewspaperController::class, 'show']);
        Route::get('/{id}/download', [NewspaperController::class, 'download']);
    });

    Route::get('/discounts', [DiscountController::class, 'index'])->middleware('section:discounts');

    Route::prefix('vacancies')->middleware('section:vacancies')->group(function () {
        Route::get('/', [JobVacancyController::class, 'index']);
        Route::get('/{id}', [JobVacancyController::class, 'show']);
        Route::post('/respond', [JobVacancyController::class, 'response']);
    });

    Route::prefix('council')->middleware('section:council')->group(function () {
        Route::get('/members', [CouncilController::class, 'members']); 
        Route::get('/plans', [CouncilController::class, 'plans']);
    });

    Route::get('/canteen/menus', [CanteenController::class, 'index'])->middleware('section:social');

    Route::get('/social-services', [MedicalServiceController::class, 'index'])->middleware('section:social');
    // Route::get('/social-services/{id}', [MedicalServiceController::class, 'show']);
    // Route::get('/social-services/contact', [MedicalServiceController::class, 'contacts']);
    Route::post('/social-services/appointment', [MedicalServiceController::class, 'storeAppointment'])->middleware('section:social');

    Route::get('/posts', [PostController::class, 'index'])->middleware('section:blog');
    Route::get('/posts/{id}', [PostController::class, 'show'])->middleware('section:blog');

    Route::get('/announcements', [AnnouncementController::class, 'index'])->middleware('section:announcements');
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->middleware('section:announcements');
    Route::get('/labor-protection', [LaborProtectionSectionController::class, 'index']);
    Route::get('/about-company', [CompanyController::class, 'about']);
});