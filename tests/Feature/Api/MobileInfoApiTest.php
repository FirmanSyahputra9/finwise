<?php

use App\Models\Account;
use App\Models\MagangHubAttendance;
use App\Models\MagangHubConnection;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\PendingEmailChangeNotification;
use App\Services\MagangHubClient;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

it('scopes mobile attendance and limits admin reports', function () {
    [$admin,$viewer] = User::factory()->count(2)->create();
    $this->actingAs($viewer, 'sanctum')->getJson('/api/v1/admin/users')->assertForbidden();
    $this->getJson('/api/v1/admin/bloom')->assertForbidden();
    $this->getJson('/api/v1/releases')->assertOk()->assertJsonStructure(['data']);
    $this->getJson('/api/v1/maganghub/status')->assertJsonPath('data.connected', false);
    $this->getJson('/api/v1/maganghub/calendar')->assertNotFound();
    MagangHubConnection::query()->create(['user_id' => $viewer->id, 'access_token' => 'secret']);
    foreach ([$admin, $viewer] as $u) {
        MagangHubAttendance::query()->create(['user_id' => $u->id, 'date' => now('Asia/Jakarta')->toDateString(), 'status' => 'present']);
    }
    $this->getJson('/api/v1/maganghub/status')->assertJsonPath('data.connected', true)->assertDontSee('secret');
    $this->getJson('/api/v1/maganghub/calendar')->assertOk()->assertJsonCount(1, 'data.attendances');
    $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/users')->assertOk()->assertDontSee('password');
    $this->getJson('/api/v1/admin/bloom')->assertOk();
});

it('ranks completed sudoku games only without exposing puzzles', function () {
    $user = User::factory()->create();
    foreach (['completed', 'playing'] as $status) {
        DB::table('sudoku_games')->insert(['user_id' => $user->id, 'status' => $status, 'score' => 17, 'started_at' => now(), 'difficulty' => 'easy', 'board' => '[]', 'puzzle' => '[]', 'solution' => '[]']);
    }
    $this->actingAs($user, 'sanctum')->getJson('/api/v1/games/sudoku/rankings')->assertJsonPath('data.0.total_score', 17)->assertDontSee('solution');
    $this->getJson('/api/v1/games/sudoku/rankings?type=bad')->assertUnprocessable();
});

it('requires the current password and revokes api sessions after changing credentials', function () {
    $user = User::factory()->create(['password' => 'old-password']);
    $user->createToken('device');
    $data = ['password' => 'new-password', 'password_confirmation' => 'new-password'];
    $this->actingAs($user, 'sanctum')->putJson('/api/v1/me/password', $data + ['current_password' => 'wrong'])->assertUnprocessable();
    $this->putJson('/api/v1/me/password', $data + ['current_password' => 'old-password'])->assertOk();
    expect($user->tokens()->count())->toBe(0);
});

it('requires a signed single use link and honors cancellation of email changes', function () {
    Notification::fake();
    $user = User::factory()->create(['password' => 'old-password']);
    $this->actingAs($user, 'sanctum');
    $link = '';
    foreach (['first@example.com', 'second@example.com'] as $email) {
        $this->postJson('/api/v1/me/email', ['email' => $email, 'current_password' => 'old-password'])->assertStatus(202);
        Notification::assertSentOnDemand(PendingEmailChangeNotification::class, function ($n, $channels, $recipient) use (&$link, $email) {
            if ($recipient->routes['mail'] !== $email) {
                return false;
            }
            $link = $n->toMail($recipient)->actionUrl;

            return true;
        });
        if ($email === 'first@example.com') {
            $this->deleteJson('/api/v1/me/email')->assertOk();
            $this->getJson($link)->assertGone();
        }
    }
    $this->getJson($link.'&bad=1')->assertForbidden();
    $this->getJson($link)->assertOk();
    $this->getJson($link)->assertGone();
    expect($user->fresh()->email)->toBe('second@example.com');
});

it('groups custom date ranges and exports only matching owner transactions', function () {
    [$user,$other] = User::factory()->count(2)->create();
    foreach ([$user, $other] as $u) {
        $account = Account::query()->create(['user_id' => $u->id, 'name' => 'Cash', 'type' => 'cash', 'opening_balance' => 0]);
        Transaction::query()->create(['user_id' => $u->id, 'account_id' => $account->id, 'type' => 'income', 'amount' => 200, 'date' => '2026-01-31', 'note' => $u->is($user) ? '=test' : 'secret']);
    }
    $filter = 'date_from=2026-01-31&date_to=2026-02-01';
    $this->actingAs($user, 'sanctum')->getJson('/api/v1/analysis?period=monthly&'.$filter)->assertOk()->assertJsonCount(2, 'data.rows')->assertJsonPath('data.totals.income', 200);
    $this->getJson('/api/v1/analysis?date_from=2020-01-01&date_to=2026-02-01')->assertUnprocessable();
    $csv = $this->get('/api/v1/transactions/export?'.$filter)->assertOk()->assertDownload('transactions.csv')->streamedContent();
    expect($csv)->toContain("'=test")->not->toContain('secret');
});

it('keeps upstream credentials private and filters daily logs by participant', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-23 12:00', 'Asia/Jakarta'));
    $client = Mockery::mock(MagangHubClient::class);
    $this->app->instance(MagangHubClient::class, $client);
    $client->shouldReceive('login')->once()->andReturn(['access_token' => 'upstream-secret', 'token_type' => 'Bearer']);
    $client->shouldReceive('participantProfile')->andReturn(['participant_id' => 'one', 'name' => 'Name', 'internship_start_date' => '2026-12-01', 'internship_end_date' => '2027-03-01', 'province_code' => null, 'regency_code' => null, 'off_days' => []]);
    $client->shouldReceive('holidays')->andReturn([]);
    $client->shouldReceive('dailyLogs')->once()->andReturn([
        ['date' => '2026-12-23', 'participant_id' => 'one', 'activity_log' => 'allowed', 'token' => 'upstream-secret'],
        ['date' => '2026-12-23', 'participant_id' => 'another', 'activity_log' => 'hidden'],
    ]);
    $path = '/api/v1/maganghub';
    $this->actingAs(User::factory()->create(), 'sanctum')->postJson($path.'/connection', ['username' => 'name', 'password' => 'private'])->assertOk()->assertDontSee('upstream-secret');
    $this->getJson($path.'/logs?date=2026-12-23')->assertOk()->assertSee('allowed')->assertDontSee('hidden')->assertDontSee('upstream-secret');
    $this->getJson($path.'/logs?date=2026-12-24')->assertJsonPath('data.0.reason', 'future');
    $this->deleteJson($path.'/connection')->assertOk();
    $this->getJson($path.'/logs')->assertNotFound();
});
