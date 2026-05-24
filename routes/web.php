<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\SurveyAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::group(['prefix' => 'admin'], function () {
    Voyager::routes();
    Route::post('support-threads/{thread}/send', [ChatController::class, 'send'])
        ->name('admin.support-threads.send');
    Route::put('accommodation-pages/{id}', function($id) {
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
    })->name('voyager.accommodation-pages.update');
});

Route::resource('surveys', SurveyAdminController::class);

Route::get('/test-chat', function () {
    return view('test-chat');
});

Route::post('admin/application-participants/mass-delete', [
    'uses' => '\App\Http\Controllers\ApplicationParticipantController@massDelete',
    'as' => 'voyager.application-participants.massDelete'
]);