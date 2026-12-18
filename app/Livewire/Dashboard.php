<?php

namespace App\Livewire;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\MagangHubClient;
use App\Support\OfflineFinanceSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public string $magangHubUsername = '';

    public string $magangHubPassword = '';

    public int $magangHubPeriodOffset = 0;

    #[Locked]
    public ?string $magangHubInternshipStartDate = null;

    #[Locked]
    public ?string $magangHubInternshipEndDate = null;

    #[Locked]
    public ?string $magangHubProvinceCode = null;

    #[Locked]
    public ?string $magangHubRegencyCode = null;

    #[Locked]
    public ?string $magangHubParticipantName = null;

    /** @var list<string> */
    #[Locked]
    public array $magangHubOffDays = ['SATURDAY', 'SUNDAY'];

    /** @var list<string> */
    #[Locked]
    public array $magangHubHolidayDates = [];

    /** @var array<string, string> */
    #[Locked]
    public array $magangHubHolidayNames = [];

    #[Locked]
    public bool $magangHubHolidaysLoaded = false;

    #[Locked]
    public ?string $magangHubSelectedLogDate = null;

    #[Locked]
    public ?string $magangHubSelectedDateReason = null;

    /** @var list<array<string, mixed>> */
    #[Locked]
    public array $magangHubDailyLogs = [];

    /** @var array<string, string|null> */
    #[Locked]
    public array $magangHubDailyLogStates = [];

    /** @var list<string> */
    #[Locked]
    public array $magangHubLoadedPeriodStarts = [];

    public function mount(MagangHubClient $client): void
    {
        if (request()->query->has('period')) {
            $this->redirect(route('dashboard'), navigate: true);

            return;
        }

        if (! $this->magangHubAttendanceVisible()) {
            return;
        }

        $connection = $this->authenticatedUser()->magangHubConnection;
        if ($connection) {
            $profileKey = 'maganghub:profile:'.($connection->participant_id ?: $connection->id);
            try {
                $profile = Cache::remember($profileKey, now()->addHours(6), fn (): array => $client->participantProfile($connection->access_token));
                $this->magangHubInternshipStartDate = $profile['internship_start_date'];
                $this->magangHubInternshipEndDate = $profile['internship_end_date'];
                $this->magangHubParticipantName = $profile['name'] ?? null;
                $this->magangHubProvinceCode = $profile['province_code'] ?? null;
                $this->magangHubRegencyCode = $profile['regency_code'] ?? null;
                $this->magangHubOffDays = $profile['off_days'];
            } catch (\Throwable) {
                // Keep the cached calendar available if the profile endpoint is temporarily unavailable.
            }
        }

    }

    public function connectMagangHub(MagangHubClient $client): void
    {
        if (! $this->magangHubAttendanceVisible()) {
            return;
        }

        $values = $this->validate([
            'magangHubUsername' => ['required', 'string', 'max:255'],
            'magangHubPassword' => ['required', 'string', 'max:255'],
        ]);

        try {
            $auth = $client->login($values['magangHubUsername'], $values['magangHubPassword']);
            $profile = $client->participantProfile($auth['access_token']);
            $this->magangHubInternshipStartDate = $profile['internship_start_date'];
            $this->magangHubInternshipEndDate = $profile['internship_end_date'];
            $this->magangHubParticipantName = $profile['name'] ?? null;
            $this->magangHubProvinceCode = $profile['province_code'] ?? null;
            $this->magangHubRegencyCode = $profile['regency_code'] ?? null;
            $this->magangHubOffDays = $profile['off_days'];
            $connection = $this->authenticatedUser()->magangHubConnection()->updateOrCreate([], [
                'participant_id' => $profile['participant_id'],
                'access_token' => $auth['access_token'],
                'token_type' => $auth['token_type'],
            ]);
            $this->reset('magangHubPassword', 'magangHubUsername');
            $this->resetValidation();
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages(['magangHubPassword' => $exception->getMessage()]);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['magangHubPassword' => __('ui.maganghub_login_error')]);
        }
    }

    public function previousMagangHubPeriod(MagangHubClient $client): void
    {
        if (! $this->magangHubAttendanceVisible()) {
            return;
        }

        $currentOffset = $this->currentMagangHubPeriodOffset();
        [$minimumOffset] = $this->magangHubPeriodOffsetBounds();
        if ($currentOffset > $minimumOffset) {
            $this->magangHubPeriodOffset = $currentOffset - 1;
            $this->clearMagangHubDailyLogs();
            $this->loadMagangHubCalendarStatuses($client);
        }
    }

    public function nextMagangHubPeriod(MagangHubClient $client): void
    {
        if (! $this->magangHubAttendanceVisible()) {
            return;
        }

        $currentOffset = $this->currentMagangHubPeriodOffset();
        [, $maximumOffset] = $this->magangHubPeriodOffsetBounds();
        if ($currentOffset < $maximumOffset) {
            $this->magangHubPeriodOffset = $currentOffset + 1;
            $this->clearMagangHubDailyLogs();
            $this->loadMagangHubCalendarStatuses($client);
        }
    }

    public function loadMagangHubCalendarStatuses(MagangHubClient $client): void
    {
        if (! $this->magangHubAttendanceVisible()) {
            return;
        }

        [$periodStart, $periodEnd] = $this->magangHubPeriodDates();
        $periodKey = $periodStart->toDateString();
        if (in_array($periodKey, $this->magangHubLoadedPeriodStarts, true)) {
            return;
        }

        $connection = $this->authenticatedUser()->magangHubConnection;
        if (! $connection) {
            return;
        }

        try {
            if (! $this->magangHubHolidaysLoaded) {
                $holidayKey = 'maganghub:holidays:'.($connection->participant_id ?: $connection->id);
                $holidays = Cache::remember($holidayKey, now()->addHours(24), fn (): array => $client->holidays(
                    $connection->access_token,
                    $this->magangHubProvinceCode,
                    $this->magangHubRegencyCode,
                ));
                $this->magangHubHolidayDates = array_map(fn (array $holiday): string => $holiday['date'], $holidays);
                $this->magangHubHolidayNames = collect($holidays)
                    ->mapWithKeys(fn (array $holiday): array => [$holiday['date'] => $holiday['name']])
                    ->all();
                $this->magangHubHolidaysLoaded = true;
            }

            $firstDate = $this->magangHubInternshipStartDate
                ? CarbonImmutable::parse($this->magangHubInternshipStartDate)
                : $periodStart;
            $lastDate = $this->magangHubInternshipEndDate
                ? CarbonImmutable::parse($this->magangHubInternshipEndDate)
                : $periodEnd;
            $dates = [];
            for ($date = $periodStart->copy(); $date <= $periodEnd; $date = $date->addDay()) {
                $dateString = $date->toDateString();
                if ($date->isAfter(today()) || $this->magangHubIsOffDay($date) || in_array($dateString, $this->magangHubHolidayDates, true)
                    || ! $date->betweenIncluded($firstDate, $lastDate)) {
                    continue;
                }
                $dates[] = $dateString;
            }

            $periodCacheKey = 'maganghub:period:'.($connection->participant_id ?: $connection->id).':'.$periodKey;
            $logsByDate = Cache::remember($periodCacheKey, now()->addMinutes(15), fn (): array => $client->dailyLogsForDates(
                $connection->access_token,
                $connection->participant_id,
                $dates,
            ));
            foreach ($logsByDate as $date => $logs) {
                $this->magangHubDailyLogStates[$date] = $this->magangHubLogState($logs);
            }
            $this->magangHubLoadedPeriodStarts[] = $periodKey;
            $this->resetErrorBag('magangHubDailyLogs');
        } catch (\Throwable) {
            $this->addError('magangHubDailyLogs', __('ui.maganghub_daily_log_error'));
        }
    }

    public function initializeMagangHubCalendar(MagangHubClient $client): void
    {
        if (! $this->magangHubAttendanceVisible()) {
            return;
        }

        $this->loadMagangHubCalendarStatuses($client);
    }

    public function showMagangHubDailyLogs(string $date, MagangHubClient $client): void
    {
        if (! $this->magangHubAttendanceVisible()) {
            return;
        }

        try {
            $selectedDate = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        } catch (\Throwable) {
            return;
        }
        if (! $selectedDate || $selectedDate->toDateString() !== $date) {
            return;
        }

        [$periodStart, $periodEnd] = $this->magangHubPeriodDates();
        if (! $selectedDate->betweenIncluded($periodStart, $periodEnd)) {
            return;
        }
        if ($this->magangHubSelectedLogDate === $date && ! $this->getErrorBag()->has('magangHubDailyLogs')) {
            return;
        }

        $connection = $this->authenticatedUser()->magangHubConnection;
        if (! $connection) {
            return;
        }

        try {
            $this->loadMagangHubCalendarStatuses($client);
            if (! $this->magangHubHolidaysLoaded) {
                return;
            }
            $this->magangHubSelectedLogDate = $date;
            $this->magangHubDailyLogs = [];
            $this->magangHubSelectedDateReason = null;
            if (in_array($date, $this->magangHubHolidayDates, true)) {
                $this->magangHubSelectedDateReason = __('ui.maganghub_holiday_reason', ['name' => $this->magangHubHolidayNames[$date] ?? __('ui.maganghub_legend_off')]);

                return;
            }
            if ($this->magangHubIsOffDay($selectedDate)) {
                $weekday = strtolower(substr($selectedDate->englishDayOfWeek, 0, 3));
                $this->magangHubSelectedDateReason = __('ui.maganghub_weekly_off_reason', ['day' => __('ui.maganghub_weekday_'.$weekday)]);

                return;
            }
            if ($selectedDate->isAfter(today())) {
                $this->magangHubSelectedDateReason = __('ui.maganghub_upcoming_reason');

                return;
            }

            $this->magangHubDailyLogs = $client->dailyLogs($connection->access_token, $date, $connection->participant_id);
            $this->magangHubDailyLogStates[$date] = $this->magangHubLogState($this->magangHubDailyLogs);
            $this->resetErrorBag('magangHubDailyLogs');
        } catch (\Throwable) {
            $this->addError('magangHubDailyLogs', __('ui.maganghub_daily_log_error'));
        }
    }

    public function clearMagangHubDailyLogs(): void
    {
        if (! $this->magangHubAttendanceVisible()) {
            return;
        }

        $this->magangHubSelectedLogDate = null;
        $this->magangHubSelectedDateReason = null;
        $this->magangHubDailyLogs = [];
        $this->resetErrorBag('magangHubDailyLogs');
    }

    /** @param list<array<string, mixed>> $logs */
    private function magangHubLogState(array $logs): ?string
    {
        $state = data_get($logs, '0.state');

        return is_string($state) ? strtoupper($state) : ($logs === [] ? 'EMPTY' : null);
    }

    private function magangHubIsOffDay(CarbonImmutable $date): bool
    {
        return in_array(strtoupper($date->englishDayOfWeek), $this->magangHubOffDays, true);
    }

    private function currentMagangHubPeriodOffset(): int
    {
        [$minimumOffset, $maximumOffset] = $this->magangHubPeriodOffsetBounds();

        return max($minimumOffset, min($maximumOffset, $this->magangHubPeriodOffset));
    }

    private function magangHubAttendanceVisible(): bool
    {
        return request()->cookie('finwise_maganghub_visibility') === '1';
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    private function magangHubPeriodDates(?int $requestedOffset = null): array
    {
        $reference = today();
        if ($reference->day <= 20) {
            $reference = $reference->subMonthNoOverflow();
        }
        [$minimumOffset, $maximumOffset] = $this->magangHubPeriodOffsetBounds();
        $offset = max($minimumOffset, min($maximumOffset, $requestedOffset ?? $this->magangHubPeriodOffset));
        $start = $reference->copy()->startOfMonth()->day(21)->addMonthsNoOverflow($offset);
        $end = $start->copy()->addMonthNoOverflow()->day(20);

        return [$start, $end];
    }

    /** @return array{int, int} */
    private function magangHubPeriodOffsetBounds(?CarbonImmutable $reference = null): array
    {
        $reference ??= today();
        if ($reference->day <= 20) {
            $reference = $reference->subMonthNoOverflow();
        }
        $activeStart = $reference->startOfMonth()->day(21);
        $firstPeriod = $this->magangHubInternshipStartDate
            ? $this->magangHubPeriodAnchor(CarbonImmutable::parse($this->magangHubInternshipStartDate))
            : $activeStart->copy()->subMonthsNoOverflow(24);
        $lastPeriod = $this->magangHubInternshipEndDate
            ? $this->magangHubPeriodAnchor(CarbonImmutable::parse($this->magangHubInternshipEndDate))
            : $activeStart;

        return [$this->magangHubMonthOffset($activeStart, $firstPeriod), $this->magangHubMonthOffset($activeStart, $lastPeriod)];
    }

    private function magangHubMonthOffset(CarbonImmutable $reference, CarbonImmutable $target): int
    {
        return (($target->year - $reference->year) * 12) + $target->month - $reference->month;
    }

    private function magangHubPeriodAnchor(CarbonImmutable $date): CarbonImmutable
    {
        if ($date->day <= 20) {
            $date = $date->subMonthNoOverflow();
        }

        return $date->startOfMonth()->day(21);
    }

    private function magangHubPeriodIndex(CarbonImmutable $periodStart, CarbonImmutable $internshipDate): int
    {
        $firstPeriod = $this->magangHubPeriodAnchor($internshipDate);
        $selectedPeriod = $this->magangHubPeriodAnchor($periodStart);

        return (($selectedPeriod->year - $firstPeriod->year) * 12) + $selectedPeriod->month - $firstPeriod->month + 1;
    }

    public function disconnectMagangHub(): void
    {
        if (! $this->magangHubAttendanceVisible()) {
            return;
        }

        $this->authenticatedUser()->magangHubConnection()->delete();
    }

    public function render(): View
    {
        $now = now();

        $month = fn (TransactionType $type) => (int) Transaction::ofType($type)
            ->inMonth($now->year, $now->month)
            ->sum('amount');

        $accounts = Account::all();
        $offlineDataJson = json_encode(OfflineFinanceSnapshot::forCurrentUser(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);

        $magangHubData = [];
        if ($this->magangHubAttendanceVisible()) {
            $magangHubPeriodOffset = $this->magangHubPeriodOffset;
            [$periodStart, $periodEnd] = $this->magangHubPeriodDates($magangHubPeriodOffset);
            $magangHubConnection = $this->authenticatedUser()->magangHubConnection;
            $calendarStart = $periodStart->copy()->startOfWeek(CarbonImmutable::MONDAY);
            $calendarEnd = $periodEnd->copy()->endOfWeek(CarbonImmutable::MONDAY);
            [$minimumOffset, $maximumOffset] = $this->magangHubPeriodOffsetBounds();
            $calendarDays = [];
            for ($day = $calendarStart->copy(); $day <= $calendarEnd; $day = $day->addDay()) {
                $date = $day->toDateString();
                $calendarDays[] = [
                    'date' => $day->copy(),
                    'in_period' => $day->betweenIncluded($periodStart, $periodEnd),
                    'is_day_off' => $this->magangHubIsOffDay($day),
                    'is_holiday' => in_array($date, $this->magangHubHolidayDates, true),
                    'holiday_name' => $this->magangHubHolidayNames[$date] ?? null,
                    'daily_log_state' => $day->isAfter(today())
                        ? null
                        : ($this->magangHubSelectedLogDate === $date
                            ? $this->magangHubLogState($this->magangHubDailyLogs)
                            : ($this->magangHubDailyLogStates[$date] ?? 'EMPTY')),
                    'is_future' => $day->isAfter(today()),
                ];
            }
            $magangHubData = [
                'magangHubConnection' => $magangHubConnection,
                'magangHubCalendarDays' => $calendarDays,
                'magangHubPeriodStart' => $periodStart,
                'magangHubPeriodEnd' => $periodEnd,
                'magangHubPeriodOffset' => $magangHubPeriodOffset,
                'magangHubCalendarLoading' => ! in_array($periodStart->toDateString(), $this->magangHubLoadedPeriodStarts, true)
                    && ! $this->getErrorBag()->has('magangHubDailyLogs'),
                'magangHubPeriodNumber' => $this->magangHubInternshipStartDate
                    ? $this->magangHubPeriodIndex($periodStart, CarbonImmutable::parse($this->magangHubInternshipStartDate))
                    : 1 - $magangHubPeriodOffset,
                'hasPreviousMagangHubPeriod' => $magangHubPeriodOffset > $minimumOffset,
                'hasNextMagangHubPeriod' => $magangHubPeriodOffset < $maximumOffset,
            ];
        }

        return view('livewire.dashboard', $magangHubData + [
            'totalBalance' => $accounts->sum->balance,
            'income' => $month(TransactionType::Income),
            'expense' => $month(TransactionType::Expense),
            'accounts' => $accounts,
            'offlineCategories' => Category::orderBy('name')->get(),
            'offlineDataJson' => $offlineDataJson,
            'recent' => Transaction::with(['category', 'account'])->latest('date')->latest('id')->limit(5)->get(),
            'budgets' => Budget::with('category')->where('month', $now->month)->where('year', $now->year)->get(),
            'monthlyBudget' => (int) DB::table('monthly_budget_limits')->where('user_id', Auth::id())->where('month', $now->month)->where('year', $now->year)->value('amount'),
            'allocatedBudget' => (int) Budget::where('month', $now->month)->where('year', $now->year)->sum('amount'),
        ]);
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
