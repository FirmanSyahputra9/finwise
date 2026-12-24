<?php

use App\Livewire\Finance\Dashboard;
use App\Models\MagangHubConnection;
use App\Models\User;
use App\Services\MagangHubClient;
use App\Services\MagangHubUnauthorizedException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function livewireMagangHubDashboard()
{
    return Livewire::withCookies(['finwise_maganghub_visibility' => '1'])->test(Dashboard::class);
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));
});

it('stores an encrypted Monev token for its owner', function () {
    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('login')->once()->with('firman@example.test', 'secret-password')
        ->andReturn(['access_token' => 'private-monev-token', 'token_type' => 'Bearer']);
    $client->shouldReceive('participantProfile')->once()->with('private-monev-token')
        ->andReturn([
            'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
            'name' => 'Firman Syahputra',
            'internship_start_date' => '2026-09-21',
            'internship_end_date' => '2027-03-20',
            'off_days' => ['SATURDAY', 'SUNDAY'],
            'province_code' => null,
            'regency_code' => null,
        ]);
    $client->shouldNotReceive('dailyLogs');
    app()->instance(MagangHubClient::class, $client);
    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])
        ->actingAs(User::factory()->create());

    livewireMagangHubDashboard()
        ->set('magangHubUsername', 'firman@example.test')
        ->set('magangHubPassword', 'secret-password')
        ->call('connectMagangHub')
        ->assertHasNoErrors()
        ->assertSet('magangHubPassword', '')
        ->assertSet('magangHubInternshipStartDate', '2026-09-21')
        ->assertSet('magangHubInternshipEndDate', '2027-03-20');

    $connection = MagangHubConnection::query()->firstOrFail();
    $stored = DB::table('maganghub_connections')->where('id', $connection->id)->first();
    expect($connection->access_token)->toBe('private-monev-token')
        ->and($connection->participant_name)->toBe('Firman Syahputra')
        ->and($connection->internship_start_date->toDateString())->toBe('2026-09-21')
        ->and($connection->internship_end_date->toDateString())->toBe('2027-03-20')
        ->and($stored->access_token)->not->toBe('private-monev-token')
        ->and($stored->access_token)->not->toContain('secret-password');
});

it('keeps the participant name and period navigation after reload when the profile endpoint fails', function () {
    Cache::flush();

    $user = User::factory()->create();
    $participantId = '24e8aaa8-d2ac-45e0-981e-0e268ba94f20';
    $user->magangHubConnection()->create([
        'participant_id' => $participantId,
        'participant_name' => 'Firman Syahputra',
        'internship_start_date' => '2026-09-21',
        'internship_end_date' => '2027-03-20',
        'access_token' => 'owner-token',
        'token_type' => 'Bearer',
    ]);

    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('participantProfile')->once()->with('owner-token')->andReturn([
        'participant_id' => null,
        'name' => null,
        'internship_start_date' => null,
        'internship_end_date' => null,
        'province_code' => null,
        'regency_code' => null,
        'off_days' => ['SATURDAY', 'SUNDAY'],
    ]);
    $client->shouldReceive('holidays')->once()->andReturn([]);
    $client->shouldReceive('dailyLogsForDates')->twice()->andReturn([]);
    app()->instance(MagangHubClient::class, $client);

    Cache::put('maganghub:profile:'.$participantId, [
        'participant_id' => null,
        'name' => null,
        'internship_start_date' => null,
        'internship_end_date' => null,
    ]);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);

    livewireMagangHubDashboard()
        ->assertSee('Firman Syahputra')
        ->assertDontSee($participantId)
        ->assertSee(__('ui.maganghub_period_number', ['number' => 3]))
        ->call('previousMagangHubPeriod')
        ->assertSet('magangHubPeriodOffset', -1)
        ->assertSee(__('ui.maganghub_period_number', ['number' => 2]))
        ->call('nextMagangHubPeriod')
        ->assertSet('magangHubPeriodOffset', 0)
        ->assertSee(__('ui.maganghub_period_number', ['number' => 3]));

    expect(Cache::has('maganghub:profile:'.$participantId))->toBeFalse();
});

it('gets the participant ID and internship dates from the authenticated Monev profile', function () {
    Http::fake(function (Request $request) {
        if (str_ends_with($request->url(), '/users/me')) {
            return Http::response(['data' => [
                'id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
                'name' => 'Firman Syahputra',
                'program_participant_id' => '01a071cd-f120-701e-88ef-8a2a37bed501',
                'internship_start_date' => '2026-09-21T00:00:00+07:00',
                'internship_end_date' => '2027-03-20T23:59:59+07:00',
                'internship_location_province_code' => '12',
                'internship_location_regency_code' => '1271',
                'off_days' => ['SATURDAY', 'SUNDAY'],
            ]]);
        }

        return Http::response([], 404);
    });

    $client = app(MagangHubClient::class);
    $participantId = $client->participantId('api-token');

    expect($participantId)->toBe('24e8aaa8-d2ac-45e0-981e-0e268ba94f20')
        ->and($client->participantProfile('api-token'))->toBe([
            'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
            'name' => 'Firman Syahputra',
            'internship_start_date' => '2026-09-21',
            'internship_end_date' => '2027-03-20',
            'province_code' => '12',
            'regency_code' => '1271',
            'off_days' => ['SATURDAY', 'SUNDAY'],
        ]);
});

it('identifies an unauthorized Monev profile token separately from temporary failures', function () {
    Http::fake(fn (Request $request) => str_ends_with($request->url(), '/users/me')
        ? Http::response(['message' => 'Unauthorized'], 401)
        : Http::response([], 404));

    expect(fn () => app(MagangHubClient::class)->participantProfile('expired-token'))
        ->toThrow(MagangHubUnauthorizedException::class);
});

it('recognizes an explicit no-authority response without treating other forbidden responses as expired tokens', function () {
    Http::fakeSequence()
        ->push(['message' => 'No authority to access this resource'], 403)
        ->push(['message' => 'Feature unavailable'], 403);

    $client = app(MagangHubClient::class);
    expect(fn () => $client->participantProfile('expired-token'))
        ->toThrow(MagangHubUnauthorizedException::class)
        ->and($client->participantProfile('valid-token')['participant_id'])->toBeNull();
});

it('disconnects the unauthorized MagangHub account without logging out finWise', function () {
    Cache::flush();

    $user = User::factory()->create();
    $participantId = '24e8aaa8-d2ac-45e0-981e-0e268ba94f20';
    $user->magangHubConnection()->create([
        'participant_id' => $participantId,
        'access_token' => 'expired-token',
        'token_type' => 'Bearer',
    ]);
    Cache::put('maganghub:profile:'.$participantId, [
        'participant_id' => $participantId,
        'name' => 'Firman Syahputra',
        'internship_start_date' => '2026-09-21',
        'internship_end_date' => '2027-03-20',
        'off_days' => ['SATURDAY', 'SUNDAY'],
    ]);

    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('holidays')->once()->andThrow(new MagangHubUnauthorizedException);
    app()->instance(MagangHubClient::class, $client);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);
    livewireMagangHubDashboard()
        ->call('initializeMagangHubCalendar')
        ->assertSet('magangHubNeedsReconnect', true)
        ->assertSee(__('ui.maganghub_reconnect_required'))
        ->assertSee('maganghub-username');

    expect(auth()->id())->toBe($user->id)
        ->and(MagangHubConnection::query()->where('user_id', $user->id)->exists())->toBeFalse();
});

it('follows the Monev login redirect and exchanges the SIAPKerja authorization code', function () {
    Http::fake(function (Request $request) {
        $url = $request->url();
        if (str_ends_with((string) parse_url($url, PHP_URL_PATH), '/auth/login') && str_contains($url, 'monev-api.')) {
            return Http::response('https://account.kemnaker.go.id/auth?client_id=monev', 201, [
                'Content-Type' => 'text/plain; charset=utf-8',
                'Set-Cookie' => 'monev_session=session123; Path=/; Secure',
            ]);
        }
        if ($url === 'https://account.kemnaker.go.id/auth?client_id=monev') {
            return Http::response('<meta name="csrf-token" content="csrf123">', 200, [
                'Set-Cookie' => 'account_session=account123; Path=/; Secure',
            ]);
        }
        if ($url === 'https://account.kemnaker.go.id/auth/login') {
            expect($request->data())->toMatchArray(['username' => 'user@example.test', 'password' => 'pass']);

            return Http::response(['data' => ['redirect_uri' => 'https://monev.maganghub.kemnaker.go.id/callback?code=abc&state=xyz']]);
        }
        if (str_contains($url, '/auth/login/callback')) {
            expect($request->header('Cookie'))->toContain('monev_session=session123');

            return Http::response(['data' => ['access_token' => 'test-token', 'token_type' => 'Bearer']]);
        }

        return Http::response([], 404);
    });

    expect(app(MagangHubClient::class)->login('user@example.test', 'pass'))
        ->toBe(['access_token' => 'test-token', 'token_type' => 'Bearer']);
});

it('does not query MagangHub data or call its API while visibility is disabled', function () {
    $user = User::factory()->create();
    $user->magangHubConnection()->create([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'access_token' => 'owner-token',
        'token_type' => 'Bearer', 'attendance_date' => today()->subDay(),
    ]);
    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldNotReceive('dailyLogs');
    $client->shouldNotReceive('holidays');
    $client->shouldNotReceive('dailyLogsForDates');
    $client->shouldNotReceive('participantProfile');
    app()->instance(MagangHubClient::class, $client);

    $magangHubQueries = [];
    DB::listen(function (QueryExecuted $query) use (&$magangHubQueries) {
        if (str_contains($query->sql, 'maganghub_attendances') || str_contains($query->sql, 'maganghub_connections')) {
            $magangHubQueries[] = $query->sql;
        }
    });

    $this->actingAs($user);
    Livewire::test(Dashboard::class)
        ->assertDontSee('data-maganghub-card', false)
        ->call('loadMagangHubCalendarStatuses')
        ->call('previousMagangHubPeriod')
        ->call('nextMagangHubPeriod')
        ->call('showMagangHubDailyLogs', '2026-12-04');

    expect($magangHubQueries)->toBeEmpty();
});

it('renders the calendar and disconnects only the signed-in user connection', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $user->magangHubConnection()->create([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'access_token' => 'owner-token',
        'token_type' => 'Bearer', 'attendance_date' => today(),
    ]);
    $other->magangHubConnection()->create([
        'participant_id' => '73d06695-0e64-4ca1-b59e-8f9c645ab8b7', 'access_token' => 'other-token',
        'token_type' => 'Bearer', 'attendance_date' => today(),
    ]);
    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('participantProfile')->once()->andReturn([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
        'name' => 'Firman Syahputra',
        'internship_start_date' => '2026-09-21', 'internship_end_date' => '2027-03-20', 'off_days' => ['SATURDAY', 'SUNDAY'],
    ]);
    $client->shouldNotReceive('dailyLogs');
    app()->instance(MagangHubClient::class, $client);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);
    Livewire::withCookies(['finwise_maganghub_visibility' => '1'])->test(Dashboard::class)
        ->assertSee(__('ui.maganghub_period_number', ['number' => 3]))
        ->call('disconnectMagangHub');

    expect(MagangHubConnection::query()->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(MagangHubConnection::query()->where('user_id', $other->id)->exists())->toBeTrue();
});

it('does not read attendance history when the dashboard opens', function () {
    $user = User::factory()->create();
    $user->magangHubConnection()->create([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'access_token' => 'owner-token',
        'token_type' => 'Bearer', 'attendance_date' => today()->subDay(),
    ]);
    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('participantProfile')->once()->andReturn([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
        'internship_start_date' => '2026-09-21', 'internship_end_date' => '2027-03-20', 'off_days' => ['SATURDAY', 'SUNDAY'],
    ]);
    $client->shouldNotReceive('dailyLogs');
    app()->instance(MagangHubClient::class, $client);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);
    Livewire::withCookies(['finwise_maganghub_visibility' => '1'])->test(Dashboard::class)->assertSee(__('ui.maganghub_period_number', ['number' => 3]));

    expect($user->magangHubConnection()->firstOrFail()->attendance_date->toDateString())->toBe(today()->subDay()->toDateString());
});

it('loads the internship dates from the profile endpoint for an existing connection', function () {
    $user = User::factory()->create();
    $connection = $user->magangHubConnection()->create([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
        'access_token' => 'owner-token',
        'token_type' => 'Bearer',
        'attendance_date' => today(),
    ]);
    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('participantProfile')->once()->with('owner-token')->andReturn([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
        'internship_start_date' => '2026-09-21',
        'internship_end_date' => '2027-03-20',
        'off_days' => ['SATURDAY', 'SUNDAY'],
    ]);
    $client->shouldNotReceive('dailyLogs');
    app()->instance(MagangHubClient::class, $client);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);
    Livewire::withCookies(['finwise_maganghub_visibility' => '1'])->test(Dashboard::class)
        ->assertSee(__('ui.maganghub_period_number', ['number' => 3]));

    expect($connection->fresh()->attendance_date->toDateString())->toBe(today()->toDateString());
});

it('renders selectable work dates without per-day attendance status indicators', function () {
    $user = User::factory()->create();
    $periodReference = today();
    if ($periodReference->day <= 20) {
        $periodReference = $periodReference->subMonthNoOverflow();
    }
    $user->magangHubConnection()->create([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'access_token' => 'calendar-token',
        'token_type' => 'Bearer', 'attendance_date' => today(),
    ]);
    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('participantProfile')->once()->andReturn([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
        'internship_start_date' => '2026-09-21', 'internship_end_date' => '2027-03-20', 'off_days' => ['SATURDAY', 'SUNDAY'],
    ]);
    $client->shouldReceive('holidays')->once()->andReturn([]);
    $client->shouldReceive('dailyLogsForDates')->once()->andReturn([]);
    $client->shouldNotReceive('dailyLogs');
    app()->instance(MagangHubClient::class, $client);
    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);
    Livewire::withCookies(['finwise_maganghub_visibility' => '1'])->test(Dashboard::class)
        ->assertSee('aria-label="'.__('ui.maganghub_calendar_loading').'"', false)
        ->call('initializeMagangHubCalendar')
        ->assertSee(__('ui.maganghub_period_number', ['number' => 3]))
        ->assertDontSee('Status hari ini')
        ->assertSee('wire:click="showMagangHubDailyLogs(', false)
        ->assertDontSee('wire:mouseenter', false)
        ->assertSee(__('ui.maganghub_calendar_legend'))
        ->assertSee('2026', false);
});

it('keeps future weekdays flat and selectable without requesting a daily log', function () {
    $this->travelTo(now()->setDate(2026, 12, 1));
    $user = User::factory()->create();
    $user->magangHubConnection()->create([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'access_token' => 'calendar-token',
        'token_type' => 'Bearer', 'attendance_date' => today(),
    ]);
    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('participantProfile')->once()->andReturn([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
        'name' => 'Firman Syahputra',
        'internship_start_date' => '2026-09-21', 'internship_end_date' => '2027-03-20', 'off_days' => ['SATURDAY', 'SUNDAY'],
    ]);
    $client->shouldReceive('holidays')->once()->andReturn([]);
    $client->shouldReceive('dailyLogsForDates')->once()->andReturn([]);
    $client->shouldNotReceive('dailyLogs');
    app()->instance(MagangHubClient::class, $client);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);
    Livewire::withCookies(['finwise_maganghub_visibility' => '1'])->test(Dashboard::class)
        ->call('initializeMagangHubCalendar')
        ->assertSee('aria-label="'.__('ui.maganghub_upcoming_date').'"', false)
        ->assertSee('wire:click="showMagangHubDailyLogs(\'2026-12-02\')"', false)
        ->assertSee(__('ui.maganghub_state_empty'))
        ->assertSee(__('ui.maganghub_state_approved'))
        ->call('showMagangHubDailyLogs', '2026-12-02')
        ->assertSet('magangHubSelectedDateReason', __('ui.maganghub_upcoming_reason'))
        ->assertSee(__('ui.maganghub_upcoming_reason'));
});

it('loads calendar statuses and circles today without selecting it', function () {
    $this->travelTo(now()->setDate(2026, 12, 2));
    $user = User::factory()->create();
    $user->magangHubConnection()->create([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'access_token' => 'calendar-token',
        'token_type' => 'Bearer', 'attendance_date' => today(),
    ]);
    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('participantProfile')->once()->andReturn([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
        'name' => 'Firman Syahputra',
        'internship_start_date' => '2026-09-21', 'internship_end_date' => '2027-03-20', 'off_days' => ['SATURDAY', 'SUNDAY'],
    ]);
    $client->shouldReceive('holidays')->once()->andReturn([]);
    $client->shouldReceive('dailyLogsForDates')->once()->andReturn([
        '2026-12-02' => [['date' => '2026-12-02', 'activity_log' => 'Kegiatan hari ini', 'state' => 'SUBMITTED']],
    ]);
    $client->shouldNotReceive('dailyLogs');
    app()->instance(MagangHubClient::class, $client);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);
    Livewire::withCookies(['finwise_maganghub_visibility' => '1'])->test(Dashboard::class)
        ->call('initializeMagangHubCalendar')
        ->assertSet('magangHubSelectedLogDate', null)
        ->assertSee('Firman Syahputra')
        ->assertSee(__('ui.maganghub_today_summary'))
        ->assertSee(__('ui.maganghub_state_submitted'))
        ->assertSee(__('ui.maganghub_connection_options'))
        ->assertSee('role="menuitem"', false)
        ->assertSee(__('ui.maganghub_disconnect'))
        ->assertDontSee('Kegiatan hari ini')
        ->assertSee('size-7 place-items-center rounded-full border-2 border-main font-semibold', false);
});

it('navigates through every internship period without loading daily logs', function () {
    $user = User::factory()->create();
    $reference = today();
    if ($reference->day <= 20) {
        $reference = $reference->subMonthNoOverflow();
    }
    $oldPeriodDate = $reference->startOfMonth()->day(21)->subMonthsNoOverflow(2);
    $oldPeriodEnd = $oldPeriodDate->copy()->addMonthNoOverflow()->day(20);
    $activePeriodStart = $reference->startOfMonth()->day(21);
    $activePeriodEnd = $activePeriodStart->copy()->addMonthNoOverflow()->day(20);
    $periodTwoStart = $activePeriodStart->copy()->subMonthNoOverflow();
    $periodTwoEnd = $periodTwoStart->copy()->addMonthNoOverflow()->day(20);
    $user->magangHubConnection()->create([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'access_token' => 'calendar-token',
        'token_type' => 'Bearer', 'attendance_date' => today(),
    ]);
    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('participantProfile')->once()->andReturn([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
        'internship_start_date' => '2026-09-21', 'internship_end_date' => '2027-03-20', 'off_days' => ['SATURDAY', 'SUNDAY'],
    ]);
    $client->shouldNotReceive('dailyLogs');
    $client->shouldReceive('holidays')->once()->andReturn([]);
    $client->shouldReceive('dailyLogsForDates')->times(3)->andReturn([]);
    app()->instance(MagangHubClient::class, $client);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);
    Livewire::withCookies(['finwise_maganghub_visibility' => '1'])->test(Dashboard::class)
        ->assertSet('magangHubPeriodOffset', 0)
        ->assertSee(__('ui.maganghub_period_number', ['number' => 3]))
        ->assertSee('wire:click="previousMagangHubPeriod"', false)
        ->call('previousMagangHubPeriod')
        ->assertSet('magangHubPeriodOffset', -1)
        ->assertSee(__('ui.maganghub_period_number', ['number' => 2]))
        ->assertSee($periodTwoStart->locale(app()->getLocale())->translatedFormat('d M Y').' - '.$periodTwoEnd->locale(app()->getLocale())->translatedFormat('d M Y'))
        ->assertSee('wire:click="nextMagangHubPeriod"', false)
        ->call('nextMagangHubPeriod')
        ->assertSet('magangHubPeriodOffset', 0)
        ->assertSee($activePeriodStart->locale(app()->getLocale())->translatedFormat('d M Y').' - '.$activePeriodEnd->locale(app()->getLocale())->translatedFormat('d M Y'))
        ->call('previousMagangHubPeriod')
        ->call('previousMagangHubPeriod')
        ->assertSet('magangHubPeriodOffset', -2)
        ->assertSet('magangHubInternshipStartDate', '2026-09-21')
        ->assertSee(__('ui.maganghub_period_number', ['number' => 1]))
        ->assertSee($oldPeriodDate->locale(app()->getLocale())->translatedFormat('d M Y').' - '.$oldPeriodEnd->locale(app()->getLocale())->translatedFormat('d M Y'))
        ->assertSee('button type="button" disabled aria-label="'.__('ui.maganghub_previous_period').'"', false)
        ->call('nextMagangHubPeriod')
        ->assertSet('magangHubPeriodOffset', -1)
        ->assertSee(__('ui.maganghub_period_number', ['number' => 2]));
});

it('keeps next enabled in a past period and updates the period through Livewire', function () {
    $user = User::factory()->create();
    $reference = today();
    if ($reference->day <= 20) {
        $reference = $reference->subMonthNoOverflow();
    }
    $activeStart = $reference->startOfMonth()->day(21);
    $user->magangHubConnection()->create([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'access_token' => 'calendar-token',
        'token_type' => 'Bearer', 'attendance_date' => today(),
    ]);
    $nextPeriodStart = $activeStart->copy()->subMonthNoOverflow();
    $nextPeriodEnd = $nextPeriodStart->copy()->addMonthNoOverflow()->day(20);
    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('participantProfile')->once()->andReturn([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
        'internship_start_date' => '2026-09-21', 'internship_end_date' => '2027-03-20', 'off_days' => ['SATURDAY', 'SUNDAY'],
    ]);
    $client->shouldNotReceive('dailyLogs');
    $client->shouldReceive('holidays')->once()->andReturn([]);
    $client->shouldReceive('dailyLogsForDates')->once()->andReturn([]);
    app()->instance(MagangHubClient::class, $client);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);
    Livewire::withCookies(['finwise_maganghub_visibility' => '1'])->test(Dashboard::class)
        ->set('magangHubPeriodOffset', -2)
        ->assertSee('aria-label="'.__('ui.maganghub_next_period').'"', false)
        ->assertDontSee('aria-label="'.__('ui.maganghub_next_period').'" disabled', false)
        ->assertSee('wire:click="nextMagangHubPeriod"', false)
        ->assertSet('magangHubPeriodOffset', -2)
        ->call('nextMagangHubPeriod')
        ->assertSet('magangHubPeriodOffset', -1)
        ->assertSee(__('ui.maganghub_period_number', ['number' => 2]))
        ->assertSee($nextPeriodStart->locale(app()->getLocale())->translatedFormat('d M Y').' - '.$nextPeriodEnd->locale(app()->getLocale())->translatedFormat('d M Y'));
});

it('allows next navigation through the final internship period and stops there', function () {
    $user = User::factory()->create();
    $user->magangHubConnection()->create([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'access_token' => 'calendar-token',
        'token_type' => 'Bearer', 'attendance_date' => today(),
    ]);

    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('participantProfile')->once()->andReturn([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
        'internship_start_date' => '2026-09-21', 'internship_end_date' => '2027-03-20', 'off_days' => ['SATURDAY', 'SUNDAY'],
    ]);
    $client->shouldNotReceive('dailyLogs');
    $client->shouldReceive('holidays')->once()->andReturn([]);
    $client->shouldReceive('dailyLogsForDates')->times(3)->andReturn([]);
    app()->instance(MagangHubClient::class, $client);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);
    Livewire::withCookies(['finwise_maganghub_visibility' => '1'])->test(Dashboard::class)
        ->assertSee('aria-label="'.__('ui.maganghub_next_period').'"', false)
        ->assertDontSee('button type="button" disabled aria-label="'.__('ui.maganghub_next_period').'"', false)
        ->call('nextMagangHubPeriod')
        ->assertSet('magangHubPeriodOffset', 1)
        ->assertSee(__('ui.maganghub_period_number', ['number' => 4]))
        ->call('nextMagangHubPeriod')
        ->call('nextMagangHubPeriod')
        ->assertSet('magangHubPeriodOffset', 3)
        ->assertSee(__('ui.maganghub_period_number', ['number' => 6]))
        ->assertDontSee(__('ui.maganghub_state_empty'))
        ->assertSee('button type="button" disabled aria-label="'.__('ui.maganghub_next_period').'"', false)
        ->call('nextMagangHubPeriod')
        ->assertSet('magangHubPeriodOffset', 3);
});

it('removes the old period query from the dashboard URL', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard', ['period' => '2026-10-21']))
        ->assertRedirect(route('dashboard'));
});

it('requests daily logs with the selected date and participant ID', function () {
    Http::fake(function (Request $request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        expect($query)->toMatchArray([
            'date' => '2026-12-02', 'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'limit' => '100',
        ])->and($request->hasHeader('Authorization', 'Bearer api-token'))->toBeTrue();

        return Http::response(['data' => [
            ['participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'date' => '2026-12-02', 'activity_log' => 'Mencatat kegiatan'],
            ['participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'date' => '2026-12-01', 'activity_log' => 'Tanggal lain'],
            ['participant_id' => '73d06695-0e64-4ca1-b59e-8f9c645ab8b7', 'date' => '2026-12-02', 'activity_log' => 'Peserta lain'],
        ]]);
    });

    expect(app(MagangHubClient::class)->dailyLogs(
        'api-token', '2026-12-02', '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
    ))->toBe([[
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'date' => '2026-12-02', 'activity_log' => 'Mencatat kegiatan',
    ]]);
});

it('loads and filters daily logs for multiple calendar dates in parallel', function () {
    Http::fake(function (Request $request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        $date = $query['date'] ?? '';

        return Http::response(['data' => [
            ['participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'date' => $date, 'state' => 'APPROVED'],
            ['participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'date' => '2026-12-01', 'state' => 'SUBMITTED'],
        ]]);
    });

    $logs = app(MagangHubClient::class)->dailyLogsForDates(
        'api-token', '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', ['2026-12-02', '2026-12-03'],
    );

    expect($logs)->toHaveKeys(['2026-12-02', '2026-12-03'])
        ->and($logs['2026-12-02'][0]['state'])->toBe('APPROVED')
        ->and($logs['2026-12-03'][0]['state'])->toBe('APPROVED')
        ->and(Http::recorded())->toHaveCount(2);
});

it('loads holidays from the first Monev holiday page', function () {
    Http::fake(function (Request $request) {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        expect($query)->toMatchArray(['page' => '1', 'limit' => '100'])
            ->and($request->hasHeader('Authorization', 'Bearer api-token'))->toBeTrue();

        return Http::response(['data' => [
            ['date' => '2026-12-25T00:00:00+07:00', 'name' => 'Nasional', 'scope' => 'NATIONAL'],
            ['date' => '2026-12-04', 'name' => 'Provinsi lain', 'type' => 'REGIONAL', 'scope' => 'PROVINCE', 'province_code' => '91'],
            ['date' => '2026-12-26', 'name' => 'Provinsi peserta', 'scope' => 'PROVINCE', 'province_code' => '12'],
            ['date' => '2026-12-27', 'name' => 'Kabupaten peserta', 'scope' => 'REGENCY', 'regency_code' => '1271'],
        ]]);
    });

    expect(app(MagangHubClient::class)->holidays('api-token', '12', '1271'))->toBe([
        ['date' => '2026-12-25', 'name' => 'Nasional'],
        ['date' => '2026-12-26', 'name' => 'Provinsi peserta'],
        ['date' => '2026-12-27', 'name' => 'Kabupaten peserta'],
    ]);
});

it('loads daily logs for selected work dates and skips dates listed as holidays', function () {
    $user = User::factory()->create();
    $user->magangHubConnection()->create([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20', 'access_token' => 'calendar-token',
        'token_type' => 'Bearer', 'attendance_date' => today(),
    ]);
    $client = Mockery::mock(MagangHubClient::class);
    $client->shouldReceive('participantProfile')->once()->andReturn([
        'participant_id' => '24e8aaa8-d2ac-45e0-981e-0e268ba94f20',
        'internship_start_date' => '2026-09-21', 'internship_end_date' => '2027-03-20', 'off_days' => ['SATURDAY', 'SUNDAY'], 'province_code' => '12', 'regency_code' => '1271',
    ]);
    $client->shouldReceive('holidays')->once()->with('calendar-token', '12', '1271')->andReturn([['date' => '2026-12-01', 'name' => 'Libur Daerah']]);
    $client->shouldReceive('dailyLogsForDates')->once()->withArgs(function ($token, $participantId, $dates) {
        return $token === 'calendar-token'
            && $participantId === '24e8aaa8-d2ac-45e0-981e-0e268ba94f20'
            && in_array('2026-12-02', $dates, true)
            && in_array('2026-12-04', $dates, true)
            && ! in_array('2026-12-01', $dates, true)
            && ! in_array('2026-12-05', $dates, true);
    })->andReturn([
        '2026-12-02' => [['date' => '2026-12-02', 'state' => 'SUBMITTED']],
    ]);
    $client->shouldReceive('dailyLogs')->once()->with('calendar-token', '2026-12-02', '24e8aaa8-d2ac-45e0-981e-0e268ba94f20')
        ->andReturn([[
            'date' => '2026-12-02', 'activity_log' => 'Mencatat kegiatan', 'lesson_learned' => 'Dokumentasi', 'obstacles' => 'Tidak ada', 'state' => 'SUBMITTED',
        ]]);
    app()->instance(MagangHubClient::class, $client);

    $this->withUnencryptedCookies(['finwise_maganghub_visibility' => '1'])->actingAs($user);
    Livewire::withCookies(['finwise_maganghub_visibility' => '1'])->test(Dashboard::class)
        ->call('showMagangHubDailyLogs', '2026-12-01')
        ->assertSet('magangHubSelectedLogDate', '2026-12-01')
        ->assertSet('magangHubDailyLogs', [])
        ->assertSet('magangHubSelectedDateReason', __('ui.maganghub_holiday_reason', ['name' => 'Libur Daerah']))
        ->assertSee('Libur Daerah')
        ->call('showMagangHubDailyLogs', '2026-12-05')
        ->assertSet('magangHubSelectedDateReason', __('ui.maganghub_weekly_off_reason', ['day' => __('ui.maganghub_weekday_sat')]))
        ->assertSee(__('ui.maganghub_weekly_off_reason', ['day' => __('ui.maganghub_weekday_sat')]))
        ->call('showMagangHubDailyLogs', '2026-12-02')
        ->assertSet('magangHubDailyLogStates.2026-12-02', 'SUBMITTED')
        ->assertSee('title="'.__('ui.maganghub_state_submitted').'"', false)
        ->assertSee('Mencatat kegiatan')
        ->assertSee('Dokumentasi')
        ->assertSee(__('ui.maganghub_state_submitted'))
        ->assertSee('SUBMITTED');
});
