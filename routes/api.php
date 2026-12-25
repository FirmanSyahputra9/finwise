<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BloomController;
use App\Http\Controllers\Api\V1\ChatConnectionController;
use App\Http\Controllers\Api\V1\ChatGroupController;
use App\Http\Controllers\Api\V1\ChatMessageController;
use App\Http\Controllers\Api\V1\Finance\AccountController;
use App\Http\Controllers\Api\V1\Finance\BudgetController;
use App\Http\Controllers\Api\V1\Finance\CategoryController;
use App\Http\Controllers\Api\V1\Finance\OverviewController;
use App\Http\Controllers\Api\V1\Finance\SavingsGoalController;
use App\Http\Controllers\Api\V1\Finance\TransactionController;
use App\Http\Controllers\Api\V1\MarioController;
use App\Http\Controllers\Api\V1\MobileAdminController;
use App\Http\Controllers\Api\V1\MobileInfoController;
use App\Http\Controllers\Api\V1\MobilePushTokenController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OfflineFinanceController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ProfileSecurityController;
use App\Http\Controllers\Api\V1\QuizAttemptController;
use App\Http\Controllers\Api\V1\QuizCatalogController;
use App\Http\Controllers\Api\V1\QuizEditorController;
use App\Http\Controllers\Api\V1\QuizRoomController;
use App\Http\Controllers\Api\V1\QuizTeamController;
use App\Http\Controllers\Api\V1\SudokuController;
use App\Http\Controllers\Api\V1\TransactionSyncController;
use App\Http\Controllers\Api\V1\TrashController;
use App\Http\Controllers\Chat\ChatAttachmentController;
use App\Http\Controllers\Chat\ChatCallController;
use App\Http\Controllers\Profile\ProfilePhotoController;
use App\Http\Controllers\Quiz\QuizImageController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('auth.login');
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('auth.register');
    Route::get('/auth/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->whereNumber('id')->middleware(['signed', 'throttle:6,1'])->name('auth.verification.verify');
    Route::post('/auth/email/verification-notification', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:6,1')->name('auth.verification.send');

    Route::get('/auth/email/change/{id}/{token}', [ProfileSecurityController::class, 'confirm'])->whereNumber('id')->middleware(['signed', 'throttle:6,1'])->name('email.confirm');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::get('/me/profile', [ProfileController::class, 'show'])->name('me.profile.show');
        Route::patch('/me/profile', [ProfileController::class, 'update'])->name('me.profile.update');
        Route::post('/me/profile/photo', ProfilePhotoController::class)->middleware('throttle:10,1')->name('me.profile.photo');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::prefix('quiz-rooms/{uuid}')->where(['uuid' => '[0-9a-fA-F-]{36}'])->name('quiz-rooms.')->group(function (): void {
            Route::get('/', [QuizRoomController::class, 'show'])->name('show');
            Route::get('/members', [QuizRoomController::class, 'members'])->name('members');
            Route::get('/{view}/{attempt?}', [QuizRoomController::class, 'results'])->whereIn('view', ['results', 'leaderboard'])->whereNumber('attempt')->name('results');
            Route::delete('/members/{user}/attempts', [QuizRoomController::class, 'reset'])->whereNumber('user')->name('reset');
            Route::post('/attempts', [QuizRoomController::class, 'play'])->middleware('throttle:10,1')->name('start');
            Route::get('/attempts/{attempt}/questions/{index}', [QuizRoomController::class, 'play'])->whereNumber(['attempt', 'index'])->name('question');
            Route::put('/attempts/{attempt}/answers/{index}', [QuizRoomController::class, 'play'])->whereNumber(['attempt', 'index'])->name('answer');
            Route::post('/attempts/{attempt}/advance-category', [QuizRoomController::class, 'play'])->whereNumber('attempt')->name('advance');
            Route::post('/attempts/{attempt}/complete', [QuizRoomController::class, 'play'])->whereNumber('attempt')->name('complete');
        });
        Route::get('/quiz-teams', [QuizTeamController::class, 'index']);
        Route::post('/quiz-teams', [QuizTeamController::class, 'store'])->middleware('throttle:10,1');
        Route::post('/quiz-teams/{team}/{action}', [QuizTeamController::class, 'change'])->whereNumber('team')->whereIn('action', ['invite', 'accept', 'decline', 'cancel', 'remove', 'leave', 'disband'])->middleware('throttle:30,1');
        Route::post('/quiz-teams/{teamId}/sessions', [QuizTeamController::class, 'start'])->whereNumber('teamId')->middleware('throttle:10,1');
        Route::get('/quizzes/{quiz}/team-ranking', [QuizTeamController::class, 'ranking'])->whereNumber('quiz');
        Route::delete('/quiz-team-sessions/{session}', [QuizTeamController::class, 'abandon'])->whereNumber('session');
        Route::get('/quiz-team-sessions/{session}', [QuizTeamController::class, 'game'])->whereNumber('session');
        Route::post('/quiz-team-sessions/{session}/{action}', [QuizTeamController::class, 'game'])->whereNumber('session')->whereIn('action', ['selections', 'finalize', 'advance'])->middleware('throttle:90,1');
        Route::get('/releases', [MobileInfoController::class, 'releases']);
        Route::get('/maganghub/status', [MobileInfoController::class, 'status']);
        Route::get('/maganghub/calendar', [MobileInfoController::class, 'calendar']);
        Route::get('/games/sudoku/rankings', [MobileInfoController::class, 'sudoku']);
        Route::get('/admin/users', [MobileAdminController::class, 'users']);
        Route::get('/admin/bloom', [MobileAdminController::class, 'bloom']);
        Route::put('/me/password', [ProfileSecurityController::class, 'password'])->middleware('throttle:5,1');
        Route::post('/me/email', [ProfileSecurityController::class, 'email'])->middleware('throttle:5,1');
        Route::delete('/me/email', [ProfileSecurityController::class, 'cancel']);
        Route::get('/quizzes/{quiz}/editor', [QuizEditorController::class, 'edit'])->whereNumber('quiz');
        Route::post('/quizzes/import', [QuizEditorController::class, 'preview'])->middleware('throttle:10,1');
        Route::post('/quizzes', [QuizEditorController::class, 'save'])->middleware('throttle:10,1');
        Route::put('/quizzes/{quiz}', [QuizEditorController::class, 'save'])->whereNumber('quiz')->middleware('throttle:20,1');
        Route::post('/quizzes/{quiz}/images', [QuizEditorController::class, 'upload'])->whereNumber('quiz')->middleware('throttle:30,1');
        Route::delete('/quizzes/{quiz}', [QuizEditorController::class, 'destroy'])->whereNumber('quiz');
        Route::get('/transactions/export', [TransactionController::class, 'export'])->middleware('throttle:5,1');
        Route::put('/quiz-rooms/{uuid}', [QuizRoomController::class, 'store'])->whereUuid('uuid');
        Route::delete('/quiz-rooms/{uuid}', [QuizRoomController::class, 'destroy'])->whereUuid('uuid');
        Route::post('/maganghub/connection', [MobileInfoController::class, 'connect'])->middleware('throttle:5,1');
        Route::delete('/maganghub/connection', [MobileInfoController::class, 'disconnect']);
        Route::get('/maganghub/logs', [MobileInfoController::class, 'logs'])->middleware('throttle:10,1');
        Route::post('/games/bloom/actions', [BloomController::class, 'action'])->middleware('throttle:60,1');
        Route::post('/quiz-rooms/join', [QuizRoomController::class, 'join'])->middleware('throttle:10,1')->name('quiz-rooms.join');
        Route::post('/quiz-rooms', [QuizRoomController::class, 'store'])->middleware('throttle:10,1')->name('quiz-rooms.store');
        Route::get('/quiz-rooms', [QuizRoomController::class, 'index'])->name('quiz-rooms.index');
        Route::get('/quizzes', [QuizCatalogController::class, 'index'])->name('quizzes.index');
        Route::get('/quizzes/popular', [QuizCatalogController::class, 'popular'])->name('quizzes.popular');
        Route::get('/quizzes/rankings/global', [QuizCatalogController::class, 'globalRanking'])->name('quizzes.rankings.global');
        Route::get('/quizzes/images/{uuid}', QuizImageController::class)->whereUuid('uuid')->name('quizzes.images.show');
        Route::post('/quizzes/{quiz}/attempts', [QuizAttemptController::class, 'store'])
            ->whereNumber('quiz')->middleware('throttle:10,1')->name('quizzes.attempts.store');
        Route::get('/quizzes/{quiz}/attempts', [QuizAttemptController::class, 'history'])
            ->whereNumber('quiz')->name('quizzes.attempts.index');
        Route::get('/quiz-attempts/{attempt}/questions/{index}', [QuizAttemptController::class, 'question'])
            ->whereNumber(['attempt', 'index'])->name('quiz-attempts.questions.show');
        Route::put('/quiz-attempts/{attempt}/answers/{index}', [QuizAttemptController::class, 'saveAnswer'])
            ->whereNumber(['attempt', 'index'])->name('quiz-attempts.answers.update');
        Route::post('/quiz-attempts/{attempt}/advance-category', [QuizAttemptController::class, 'advanceCategory'])
            ->whereNumber('attempt')->middleware('throttle:20,1')->name('quiz-attempts.categories.advance');
        Route::get('/quiz-attempts/{attempt}/result', [QuizAttemptController::class, 'result'])
            ->whereNumber('attempt')->name('quiz-attempts.result.show');
        Route::post('/quiz-attempts/{attempt}/complete', [QuizAttemptController::class, 'complete'])
            ->whereNumber('attempt')->middleware('throttle:10,1')->name('quiz-attempts.complete');
        Route::get('/quizzes/{quiz}', [QuizCatalogController::class, 'show'])->whereNumber('quiz')->name('quizzes.show');
        Route::get('/quizzes/{quiz}/ranking', [QuizCatalogController::class, 'ranking'])->whereNumber('quiz')->name('quizzes.ranking');
        Route::post('/devices/push-token', [MobilePushTokenController::class, 'store'])->middleware('throttle:10,1')->name('devices.push-token.store');
        Route::delete('/devices/push-token', [MobilePushTokenController::class, 'destroy'])->middleware('throttle:10,1')->name('devices.push-token.destroy');
        Route::get('/games/sudoku/current', [SudokuController::class, 'current'])->name('games.sudoku.current');
        Route::post('/games/sudoku', [SudokuController::class, 'start'])->name('games.sudoku.start');
        Route::put('/games/sudoku/{game}/cells/{index}', [SudokuController::class, 'enterNumber'])
            ->whereNumber(['game', 'index'])->name('games.sudoku.cells.update');
        Route::delete('/games/sudoku/{game}/cells/{index}', [SudokuController::class, 'clear'])
            ->whereNumber(['game', 'index'])->name('games.sudoku.cells.destroy');
        Route::post('/games/sudoku/{game}/resume', [SudokuController::class, 'resume'])->whereNumber('game')->name('games.sudoku.resume');
        Route::post('/games/sudoku/{game}/pause', [SudokuController::class, 'pause'])->whereNumber('game')->name('games.sudoku.pause');
        Route::post('/games/mario/scores', [MarioController::class, 'storeScore'])->middleware('throttle:10,1')->name('games.mario.scores.store');
        Route::get('/games/mario/rankings', [MarioController::class, 'rankings'])->name('games.mario.rankings');
        Route::get('/games/bloom/state', [BloomController::class, 'state'])->name('games.bloom.state');
        Route::put('/games/bloom/state', [BloomController::class, 'save'])->name('games.bloom.state.update');
        Route::get('/games/bloom/rankings', [BloomController::class, 'rankings'])->name('games.bloom.rankings');
        Route::get('/chat/connections', [ChatConnectionController::class, 'index'])->name('chat.connections.index');
        Route::post('/chat/connections', [ChatConnectionController::class, 'store'])->middleware('throttle:10,1')->name('chat.connections.store');
        Route::post('/chat/connections/{connection}/respond', [ChatConnectionController::class, 'respond'])
            ->whereNumber('connection')->middleware('throttle:20,1')->name('chat.connections.respond');
        Route::patch('/chat/connections/{connection}/nickname', [ChatConnectionController::class, 'updateNickname'])
            ->whereNumber('connection')->middleware('throttle:30,1')->name('chat.connections.nickname.update');
        Route::delete('/chat/connections/{connection}/nickname', [ChatConnectionController::class, 'destroyNickname'])
            ->whereNumber('connection')->middleware('throttle:30,1')->name('chat.connections.nickname.destroy');
        Route::get('/chat/groups', [ChatGroupController::class, 'index'])->name('chat.groups.index');
        Route::post('/chat/groups', [ChatGroupController::class, 'store'])->middleware('throttle:10,1')->name('chat.groups.store');
        Route::post('/chat/groups/{group}/members', [ChatGroupController::class, 'invite'])
            ->whereNumber('group')->middleware('throttle:20,1')->name('chat.groups.members.store');
        Route::delete('/chat/groups/{group}/members/{user}', [ChatGroupController::class, 'removeMember'])
            ->whereNumber(['group', 'user'])->middleware('throttle:20,1')->name('chat.groups.members.destroy');
        Route::delete('/chat/groups/{group}', [ChatGroupController::class, 'destroy'])
            ->whereNumber('group')->name('chat.groups.destroy');
        Route::get('/chat/{type}/{id}/messages', [ChatMessageController::class, 'index'])
            ->where(['type' => 'direct|group', 'id' => '[0-9]+'])->name('chat.messages.index');
        Route::post('/chat/{type}/{id}/messages', [ChatMessageController::class, 'store'])
            ->where(['type' => 'direct|group', 'id' => '[0-9]+'])->middleware('throttle:60,1')->name('chat.messages.store');
        Route::post('/chat/{type}/{id}/messages/photos', [ChatMessageController::class, 'storePhotos'])
            ->where(['type' => 'direct|group', 'id' => '[0-9]+'])->middleware('throttle:20,1')->name('chat.messages.photos.store');
        Route::get('/chat/attachments/{uuid}', ChatAttachmentController::class)
            ->whereUuid('uuid')->name('chat.attachments.show');
        Route::get('/chat/{type}/{id}/read-position', [ChatMessageController::class, 'readPosition'])
            ->where(['type' => 'direct|group', 'id' => '[0-9]+'])->name('chat.read-position.show');
        Route::post('/chat/{type}/{id}/read-position', [ChatMessageController::class, 'markRead'])
            ->where(['type' => 'direct|group', 'id' => '[0-9]+'])->name('chat.read-position.update');
        Route::patch('/chat/{type}/{id}/retention', [ChatMessageController::class, 'updateRetention'])
            ->where(['type' => 'direct|group', 'id' => '[0-9]+'])->name('chat.retention.update');
        Route::post('/chat/{connectionId}/calls', [ChatCallController::class, 'start'])
            ->whereNumber('connectionId')->middleware('throttle:10,1')->name('chat.calls.start');
        Route::get('/chat/calls/incoming', [ChatCallController::class, 'incoming'])
            ->middleware('throttle:60,1')->name('chat.calls.incoming');
        Route::post('/chat/calls/{uuid}/accept', [ChatCallController::class, 'accept'])
            ->whereUuid('uuid')->middleware('throttle:30,1')->name('chat.calls.accept');
        Route::post('/chat/calls/{uuid}/reject', [ChatCallController::class, 'reject'])
            ->whereUuid('uuid')->middleware('throttle:30,1')->name('chat.calls.reject');
        Route::post('/chat/calls/{uuid}/end', [ChatCallController::class, 'end'])
            ->whereUuid('uuid')->middleware('throttle:30,1')->name('chat.calls.end');
        Route::get('/chat/calls/{uuid}/signals', [ChatCallController::class, 'signals'])
            ->whereUuid('uuid')->middleware('throttle:90,1')->name('chat.calls.signals');
        Route::post('/chat/calls/{uuid}/signals', [ChatCallController::class, 'sendSignal'])
            ->whereUuid('uuid')->middleware('throttle:180,1')->name('chat.calls.signal');
        Route::get('/dashboard', [OverviewController::class, 'dashboard'])->name('dashboard');
        Route::get('/analysis', [OverviewController::class, 'analysis'])->name('analysis');
        Route::get('/finance/offline-snapshot', [OfflineFinanceController::class, 'snapshot'])->name('finance.offline-snapshot');
        Route::post('/transactions/sync', TransactionSyncController::class)->middleware('throttle:30,1')->name('transactions.sync');
        Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
        Route::post('/trash/{type}/{id}/restore', [TrashController::class, 'restore'])->name('trash.restore');
        Route::delete('/trash/{type}/{id}', [TrashController::class, 'destroy'])->name('trash.destroy');
        Route::delete('/trash', [TrashController::class, 'empty'])->name('trash.empty');
        Route::apiResource('accounts', AccountController::class)->where(['account' => '[0-9]+']);
        Route::apiResource('categories', CategoryController::class)->where(['category' => '[0-9]+']);
        Route::apiResource('transactions', TransactionController::class)->where(['transaction' => '[0-9]+']);
        Route::apiResource('budgets', BudgetController::class)->where(['budget' => '[0-9]+']);
        Route::apiResource('savings-goals', SavingsGoalController::class)->where(['savings_goal' => '[0-9]+']);
        Route::post('/savings-goals/{savingsGoal}/contributions', [SavingsGoalController::class, 'contribute'])
            ->whereNumber('savingsGoal')->name('savings-goals.contributions.store');
        Route::get('/monthly-budget-limit', [BudgetController::class, 'monthlyLimit'])->name('monthly-budget-limit.show');
        Route::put('/monthly-budget-limit', [BudgetController::class, 'saveMonthlyLimit'])->name('monthly-budget-limit.update');
    });
});
