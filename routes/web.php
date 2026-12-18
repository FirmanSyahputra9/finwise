<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatAttachmentController;
use App\Http\Controllers\ChatCallController;
use App\Http\Controllers\OfflineTransactionSyncController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\ProfileEmailChangeController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\QuizImageController;
use App\Livewire\Admin\BloomGarden as AdminBloomGarden;
use App\Livewire\Admin\Database as AdminDatabase;
use App\Livewire\Admin\Users as AdminUsers;
use App\Livewire\Analysis;
use App\Livewire\AppUpdates;
use App\Livewire\BloomGame;
use App\Livewire\Categories;
use App\Livewire\Chat;
use App\Livewire\Dashboard;
use App\Livewire\Mario;
use App\Livewire\More;
use App\Livewire\Profile;
use App\Livewire\Quiz;
use App\Livewire\QuizRoomPage;
use App\Livewire\QuizRooms;
use App\Livewire\QuizTeamGame;
use App\Livewire\QuizTeams;
use App\Livewire\SavingsGoals;
use App\Livewire\Sudoku;
use App\Livewire\Transactions\Index as TransactionsIndex;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('landing', ['userCount' => User::query()->count()]))->name('home');
Route::get('/manifest.webmanifest', fn () => response()->json(config('pwa.manifest'))
    ->header('Content-Type', 'application/manifest+json; charset=utf-8')
    ->header('Cache-Control', 'no-cache, must-revalidate'))
    ->name('pwa.manifest');
Route::get('/profile-photo/{path}', [ProfilePhotoController::class, 'show'])
    ->where('path', '.*')->name('profile.photo.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'createAccount'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile/email-change/{token}', [ProfileEmailChangeController::class, 'confirm'])
        ->middleware('signed')
        ->name('profile.email-change.confirm');
    Route::get('/email/verify', [AuthController::class, 'verificationNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
        ->name('verification.send');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/notifications/push-subscription', [PushSubscriptionController::class, 'store'])->middleware('throttle:10,1')->name('notifications.push-subscription.store');
    Route::delete('/notifications/push-subscription', [PushSubscriptionController::class, 'destroy'])->middleware('throttle:10,1')->name('notifications.push-subscription.destroy');
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/analysis', Analysis::class)->name('analysis');
    Route::get('/transactions', TransactionsIndex::class)->name('transactions');
    Route::get('/categories', Categories::class)->name('categories');
    Route::get('/savings-goals', SavingsGoals::class)->name('savings-goals');
    Route::get('/sudoku', Sudoku::class)->name('sudoku');
    Route::get('/mario', Mario::class)->name('mario');
    Route::get('/bloom', BloomGame::class)->name('bloom');
    Route::get('/quiz', Quiz::class)->name('quiz');
    Route::get('/quiz/images/{uuid}', QuizImageController::class)->whereUuid('uuid')->name('quiz.image.show');
    Route::get('/quiz/rooms', QuizRooms::class)->name('quiz.rooms');
    Route::get('/quiz/rooms/create/{quiz}', QuizRooms::class)->whereNumber('quiz')->name('quiz.rooms.create');
    Route::get('/quiz/room/{uuid}', QuizRoomPage::class)->whereUuid('uuid')->name('quiz.room.show');
    Route::get('/quiz/room/{room}/manage', QuizRooms::class)->whereUuid('room')->name('quiz.room.manage');
    Route::get('/quiz/teams', QuizTeams::class)->name('quiz.teams');
    Route::get('/quiz/{quiz}/teams', QuizTeams::class)->whereNumber('quiz')->name('quiz.teams.for');
    Route::get('/quiz/team-games/{session}', QuizTeamGame::class)->whereNumber('session')->name('quiz.team-games.show');
    Route::get('/profile', Profile::class)->name('profile');
    Route::get('/more', More::class)->name('more');
    Route::get('/updates', AppUpdates::class)->name('updates');
    Route::get('/admin/users', AdminUsers::class)->name('admin.users');
    Route::get('/admin/bloom', AdminBloomGarden::class)->name('admin.bloom');
    Route::get('/admin/database', AdminDatabase::class)->name('admin.database');
    Route::get('/chat', Chat::class)->name('chat');
    Route::get('/chat/{type}/{id}', Chat::class)->whereIn('type', ['direct', 'group'])->whereUuid('id')->name('chat.conversation');
    Route::get('/chat/attachments/{uuid}', ChatAttachmentController::class)->whereUuid('uuid')->name('chat.attachment');
    Route::post('/chat/{connectionId}/calls', [ChatCallController::class, 'start'])->whereNumber('connectionId')->middleware('throttle:10,1')->name('chat.calls.start');
    Route::get('/chat/calls/incoming', [ChatCallController::class, 'incoming'])->middleware('throttle:60,1')->name('chat.calls.incoming');
    Route::post('/chat/calls/{uuid}/accept', [ChatCallController::class, 'accept'])->whereUuid('uuid')->middleware('throttle:30,1')->name('chat.calls.accept');
    Route::post('/chat/calls/{uuid}/reject', [ChatCallController::class, 'reject'])->whereUuid('uuid')->middleware('throttle:30,1')->name('chat.calls.reject');
    Route::post('/chat/calls/{uuid}/end', [ChatCallController::class, 'end'])->whereUuid('uuid')->middleware('throttle:30,1')->name('chat.calls.end');
    Route::get('/chat/calls/{uuid}/signals', [ChatCallController::class, 'signals'])->whereUuid('uuid')->middleware('throttle:90,1')->name('chat.calls.signals');
    Route::post('/chat/calls/{uuid}/signals', [ChatCallController::class, 'sendSignal'])->whereUuid('uuid')->middleware('throttle:180,1')->name('chat.calls.signal');
    Route::post('/profile/photo', ProfilePhotoController::class)->middleware('throttle:10,1')->name('profile.photo');
    Route::post('/transactions/sync', OfflineTransactionSyncController::class)->middleware('throttle:30,1')->name('transactions.sync');
});
