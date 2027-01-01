<?php

use App\Http\Controllers\InterviewLinkController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\ResumeExportController;
use App\Livewire\AiSettings;
use App\Livewire\Assistant;
use App\Livewire\CareerNotes;
use App\Livewire\Interviews;
use App\Livewire\Resume\Edit;
use App\Livewire\Resume\Portfolio\ProjectList;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', [PublicProfileController::class, 'home'])->name('home');
Route::get('/@{slug}', [PublicProfileController::class, 'resume'])->name('resume.public');
Route::get('/@{slug}/pdf', [ResumeExportController::class, 'pdf'])->name('resume.pdf');
Route::get('/@{slug}/docx', [ResumeExportController::class, 'docx'])->name('resume.docx');
Route::get('/@{slug}/exports', [ResumeExportController::class, 'all'])->name('resume.exports');
Route::get('/p/{slug}', [PublicProfileController::class, 'portfolio'])->name('portfolio.public');
Route::get('/p/{slug}/project/{project}', [PublicProfileController::class, 'project'])->name('portfolio.project.detail');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/i/{token}', [InterviewLinkController::class, 'show'])->name('interview-link.show');
    Route::get('/i/{token}/text', [InterviewLinkController::class, 'text'])->name('interview-link.text');
    Route::get('/i/{token}/ask', [InterviewLinkController::class, 'ask'])->middleware('throttle:20,1,ask')->name('interview-link.ask');
});

Route::middleware('auth')->group(function () {
    Volt::route('resume', 'resume.dashboard')->name('resume.dashboard');
    Route::get('resume/edit', Edit::class)->name('resume.edit');
    Route::get('portfolio', ProjectList::class)->name('portfolio.manage');
    Route::get('assistant', Assistant::class)->name('assistant');
    Route::get('notes', CareerNotes::class)->name('notes');
    Route::get('interviews', Interviews::class)->name('interviews');

    Route::redirect('settings', 'settings/profile');
    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
    Route::get('settings/ai', AiSettings::class)->name('settings.ai');
});

require __DIR__.'/auth.php';
