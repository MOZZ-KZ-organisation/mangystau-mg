<?php

use App\Http\Controllers\AppSectionAdminController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BriefingAdminController;
use App\Http\Controllers\CabinetController;
use App\Http\Controllers\CabinetLoginController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\SecondFactorController;
use App\Http\Controllers\ContactChangeAdminController;
use App\Http\Controllers\EmployeeAccessAdminController;
use App\Http\Controllers\ExchangeLogController;
use App\Http\Controllers\EmployeeRequestAdminController;
use App\Http\Controllers\MapObjectAdminController;
use App\Http\Controllers\MedicalCheckAdminController;
use App\Http\Controllers\MedicalExamAdminController;
use App\Http\Controllers\CourseAdminController;
use App\Http\Controllers\PpeAdminController;
use App\Http\Controllers\ProductionAdminController;
use App\Http\Controllers\TerminalAdminController;
use App\Http\Controllers\ShiftCheckInAdminController;
use App\Http\Controllers\SosAdminController;
use App\Http\Controllers\SupportThreadAdminController;
use App\Http\Middleware\AuthenticateCabinet;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Кабинет сотрудника: свой вход по SMS, админку он не открывает
Route::prefix('cabinet')->name('cabinet.')->group(function () {
    Route::get('login', [CabinetLoginController::class, 'show'])->name('login');
    Route::post('login', [CabinetLoginController::class, 'sendCode'])->middleware('throttle:activation-start');
    Route::get('code', [CabinetLoginController::class, 'code'])->name('code');
    Route::post('code', [CabinetLoginController::class, 'confirm'])->middleware('throttle:cabinet-code');
    Route::post('logout', [CabinetLoginController::class, 'logout'])->name('logout');
    Route::get('language/{lang}', [CabinetLoginController::class, 'language'])->whereIn('lang', ['ru', 'kk'])->name('language');

    Route::middleware(AuthenticateCabinet::class)->group(function () {
        Route::get('/', [CabinetController::class, 'home'])->name('home');
        Route::get('schedule', [CabinetController::class, 'schedule'])->middleware('section:work_schedule')->name('schedule');
        Route::middleware('section:requests')->group(function () {
            Route::get('requests', [CabinetController::class, 'requests'])->name('requests');
            Route::post('requests', [CabinetController::class, 'storeRequest']);
            Route::post('requests/{id}/cancel', [CabinetController::class, 'cancelRequest'])->whereNumber('id')->name('requests.cancel');
            Route::post('requests/{id}/decision', [CabinetController::class, 'decideRequest'])->whereNumber('id')->name('requests.decision');
        });
        Route::get('briefings', [CabinetController::class, 'briefings'])->name('briefings');
        Route::post('briefings/{briefing}', [CabinetController::class, 'completeBriefing'])->name('briefings.complete');
        Route::get('announcements', [CabinetController::class, 'announcements'])->middleware('section:announcements')->name('announcements');
    });
});

Route::group(['prefix' => 'admin'], function () {
    Voyager::routes();
    // Только для вошедших в админку
    Route::middleware('admin.user')->group(function () {
        Route::get('second-factor', [SecondFactorController::class, 'show'])->name('admin.second-factor');
        Route::post('second-factor', [SecondFactorController::class, 'verify'])->middleware('throttle:5,1');

        Route::get('sos', [SosAdminController::class, 'index'])->name('admin.sos');
        Route::post('sos/{sos}/accept', [SosAdminController::class, 'accept'])->name('admin.sos.accept');
        Route::post('sos/{sos}/close', [SosAdminController::class, 'close'])->name('admin.sos.close');

        Route::get('briefing', [BriefingAdminController::class, 'index'])->name('admin.briefing');
        Route::post('briefing', [BriefingAdminController::class, 'store'])->name('admin.briefing.store');
        Route::get('briefing/{briefing}', [BriefingAdminController::class, 'show'])->name('admin.briefing.show');
        Route::get('briefing/{briefing}/edit', [BriefingAdminController::class, 'edit'])->name('admin.briefing.edit');
        Route::post('briefing/{briefing}', [BriefingAdminController::class, 'update'])->name('admin.briefing.update');
        Route::post('briefing/{briefing}/toggle', [BriefingAdminController::class, 'toggle'])->name('admin.briefing.toggle');

        // Подчёркивание нужно: Voyager ищет право пункта меню по адресу (browse_employee_requests)
        Route::get('employee_requests', [EmployeeRequestAdminController::class, 'index'])->name('admin.employee-requests');
        Route::get('contact_changes', [ContactChangeAdminController::class, 'index'])->name('admin.contact-changes');
        Route::post('contact_changes/{change}', [ContactChangeAdminController::class, 'decide'])->name('admin.contact-changes.decide');
        Route::get('employee_access', [EmployeeAccessAdminController::class, 'index'])->name('admin.employee-access');
        Route::post('employee_access', [EmployeeAccessAdminController::class, 'change'])->name('admin.employee-access.change');
        Route::get('app_sections', [AppSectionAdminController::class, 'index'])->name('admin.app-sections');
        Route::post('app_sections/{role}', [AppSectionAdminController::class, 'update'])->whereNumber('role')->name('admin.app-sections.update');
        Route::get('managers', [EmployeeRequestAdminController::class, 'managers'])->name('admin.managers');
        Route::post('managers', [EmployeeRequestAdminController::class, 'setPersonalManager'])->name('admin.managers.personal');
        Route::post('managers/subdivisions/{subdivision}', [EmployeeRequestAdminController::class, 'setSubdivisionManager'])->name('admin.managers.subdivision');

        Route::get('terminals', [TerminalAdminController::class, 'index'])->name('admin.terminals');
        Route::post('terminals', [TerminalAdminController::class, 'store'])->name('admin.terminals.store');
        Route::post('terminals/pass', [TerminalAdminController::class, 'changePass'])->name('admin.terminals.pass');
        Route::post('terminals/scanners', [TerminalAdminController::class, 'grant'])->name('admin.terminals.scanners');
        Route::post('terminals/scanners/{grant}/end', [TerminalAdminController::class, 'endGrant'])->name('admin.terminals.scanners.end');
        Route::post('terminals/{terminal}/code', [TerminalAdminController::class, 'code'])->name('admin.terminals.code');
        Route::post('terminals/{terminal}/toggle', [TerminalAdminController::class, 'toggle'])->name('admin.terminals.toggle');
        Route::post('terminals/{terminal}/clearance', [TerminalAdminController::class, 'clearance'])->name('admin.terminals.clearance');
        Route::get('medical_checks', [MedicalCheckAdminController::class, 'index'])->name('admin.medical-checks');
        Route::get('medical_exams', [MedicalExamAdminController::class, 'index'])->name('admin.medical-exams');
        Route::post('medical_exams', [MedicalExamAdminController::class, 'store'])->name('admin.medical-exams.store');
        Route::post('medical_exams/{exam}', [MedicalExamAdminController::class, 'destroy'])->name('admin.medical-exams.destroy');
        Route::get('shift_check_ins', [ShiftCheckInAdminController::class, 'index'])->name('admin.shift-check-ins');

        Route::get('ppe', [PpeAdminController::class, 'index'])->name('admin.ppe');
        Route::post('ppe', [PpeAdminController::class, 'store'])->name('admin.ppe.store');
        Route::post('ppe/types', [PpeAdminController::class, 'storeType'])->name('admin.ppe.types');
        Route::post('ppe/types/{type}/toggle', [PpeAdminController::class, 'toggleType'])->name('admin.ppe.types.toggle');
        Route::post('ppe/{issue}/replace', [PpeAdminController::class, 'replace'])->name('admin.ppe.replace');
        Route::post('ppe/{issue}/close', [PpeAdminController::class, 'close'])->name('admin.ppe.close');

        Route::get('courses', [CourseAdminController::class, 'index'])->name('admin.courses');
        Route::post('courses', [CourseAdminController::class, 'store'])->name('admin.courses.store');
        Route::get('courses/{course}', [CourseAdminController::class, 'show'])->name('admin.courses.show');
        Route::post('courses/{course}', [CourseAdminController::class, 'update'])->name('admin.courses.update');
        Route::post('courses/{course}/toggle', [CourseAdminController::class, 'toggle'])->name('admin.courses.toggle');
        Route::post('courses/{course}/questions', [CourseAdminController::class, 'storeQuestion'])->name('admin.courses.questions');
        Route::post('courses/{course}/questions/{question}/delete', [CourseAdminController::class, 'destroyQuestion'])->name('admin.courses.questions.destroy');

        Route::get('production', [ProductionAdminController::class, 'index'])->name('admin.production');
        Route::post('production', [ProductionAdminController::class, 'store'])->name('admin.production.store');
        Route::post('production/delete', [ProductionAdminController::class, 'destroy'])->name('admin.production.destroy');
        Route::post('production/sites', [ProductionAdminController::class, 'storeSite'])->name('admin.production.sites');
        Route::post('production/sites/{site}', [ProductionAdminController::class, 'updateSite'])->name('admin.production.sites.update');
        Route::post('production/sites/{site}/toggle', [ProductionAdminController::class, 'toggleSite'])->name('admin.production.sites.toggle');

        Route::get('map_objects', [MapObjectAdminController::class, 'index'])->name('admin.map-objects');
        Route::post('map_objects', [MapObjectAdminController::class, 'store'])->name('admin.map-objects.store');
        Route::get('map_objects/{object}', [MapObjectAdminController::class, 'edit'])->name('admin.map-objects.edit');
        Route::post('map_objects/{object}', [MapObjectAdminController::class, 'update'])->name('admin.map-objects.update');
        Route::post('map_objects/{object}/toggle', [MapObjectAdminController::class, 'toggle'])->name('admin.map-objects.toggle');
        Route::post('courses/{course}/assign', [CourseAdminController::class, 'assign'])->name('admin.courses.assign');
        Route::post('courses/{course}/unassign/{user}', [CourseAdminController::class, 'unassign'])->whereNumber('user')->name('admin.courses.unassign');

        // Только просмотр: записи журнала из админки не меняются
        Route::get('exchange_log', [ExchangeLogController::class, 'index'])->name('admin.exchange-log');
        Route::post('exchange_log/retry', [ExchangeLogController::class, 'retry'])->name('admin.exchange-log.retry');
        Route::get('audit', [AuditLogController::class, 'index'])->name('admin.audit');

        // Вместо списка Voyager. Имя то же: по нему открывается пункт меню
        Route::get('support-threads', [SupportThreadAdminController::class, 'index'])->name('voyager.support-threads.index');
        Route::post('support-threads/{thread}/send', [ChatController::class, 'send'])
            ->name('admin.support-threads.send');
        Route::put('accommodation-pages/{id}/content', function($id) {
            abort_unless(auth()->user()->hasPermission('edit_accommodation_pages'), 403);

            $page = \App\Models\AccommodationPage::findOrFail($id);
            $page->update([
                'title_ru' => request('title_ru'),
                'title_kz' => request('title_kz'),
                'content_ru' => request('content_ru'),
                'content_kz' => request('content_kz'),
            ]);
            $existingIds = request('phone_ids', []);
            \App\Models\AccommodationPhone::where('accommodation_page_id', $page->id)
                ->whereNotIn('id', $existingIds)
                ->delete();
            if (request('phones')) {
                foreach (request('phones') as $phoneId => $phone) {
                    \App\Models\AccommodationPhone::where('id', $phoneId)
                        ->update(['phone' => $phone]);
                }
            }
            if (request('new_phones')) {
                foreach (request('new_phones') as $newPhone) {
                    if (!empty(trim($newPhone))) {
                        \App\Models\AccommodationPhone::create([
                            'accommodation_page_id' => $page->id,
                            'phone' => trim($newPhone)
                        ]);
                    }
                }
            }
            return redirect()->back()->with([
                'message' => 'Успешно обновлено!', 
                'alert-type' => 'success'
            ]);
        })->name('admin.accommodation-pages.update');
    });
});
