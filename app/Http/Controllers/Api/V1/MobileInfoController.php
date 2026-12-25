<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MagangHubAttendance;
use App\Models\MagangHubConnection;
use App\Services\MagangHubClient;
use App\Services\MagangHubUnauthorizedException;
use App\Support\MagangHubPeriodCalendar;
use App\Support\ReleaseLogRepository;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileInfoController extends Controller
{
    public function releases(ReleaseLogRepository $logs): JsonResponse
    {
        return response()->json(['data' => $logs->all()]);
    }

    public function status(Request $request): JsonResponse
    {
        $row = MagangHubConnection::query()->where('user_id', $request->user()->id)->first();

        return response()->json(['data' => ['connected' => $row !== null,
            'participant_name' => $row?->participant_name,
            'internship_start_date' => $row?->internship_start_date?->toDateString(),
            'internship_end_date' => $row?->internship_end_date?->toDateString(),
            'attendance_date' => $row?->attendance_date?->toDateString()]]);
    }

    public function calendar(Request $request, MagangHubPeriodCalendar $calendar): JsonResponse
    {
        $request->validate(['offset' => 'sometimes|integer|between:-120,120']);
        $id = $request->user()->id;
        $row = MagangHubConnection::query()->where('user_id', $id)->firstOrFail();
        [$start,$end] = $calendar->dates($request->integer('offset'), $row->internship_start_date?->toDateString(),
            $row->internship_end_date?->toDateString(), CarbonImmutable::today('Asia/Jakarta'));
        $dates = MagangHubAttendance::query()->where('user_id', $id)->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date')->get(['date', 'status', 'approval_status']);

        return response()->json(['data' => ['from' => $start->toDateString(), 'to' => $end->toDateString(), 'attendances' => $dates]]);
    }

    public function connect(Request $request, MagangHubClient $client): JsonResponse
    {
        $input = $request->validate(['username' => 'required|string|max:255', 'password' => 'required|string|max:255']);
        try {
            $auth = $client->login($input['username'], $input['password']);
            $profile = $client->participantProfile($auth['access_token']);
        } catch (ConnectionException) {
            abort(503);
        } catch (\RuntimeException) {
            abort(422);
        }
        abort_if(! $profile['participant_id'], 422);
        $request->user()->magangHubConnection()->updateOrCreate([], [
            'participant_id' => $profile['participant_id'], 'participant_name' => $profile['name'],
            'internship_start_date' => $profile['internship_start_date'], 'internship_end_date' => $profile['internship_end_date'],
            'access_token' => $auth['access_token'], 'token_type' => $auth['token_type'],
        ]);

        return $this->status($request);
    }

    public function disconnect(Request $request): JsonResponse
    {
        $request->user()->magangHubConnection()->delete();

        return response()->json(['data' => ['connected' => false]]);
    }

    public function logs(Request $request, MagangHubClient $client, MagangHubPeriodCalendar $calendar): JsonResponse
    {
        $input = $request->validate(['date' => 'sometimes|date_format:Y-m-d', 'offset' => 'sometimes|integer|between:-120,120']);
        $connection = $request->user()->magangHubConnection()->firstOrFail();
        $today = CarbonImmutable::today('Asia/Jakarta');
        $token = $connection->access_token;
        try {
            $profile = $client->participantProfile($token);
            $participant = $profile['participant_id'];
            abort_unless($participant && $participant === $connection->participant_id, 409);
            $start = $profile['internship_start_date'];
            $end = $profile['internship_end_date'];
            [$from,$to] = $calendar->dates($request->integer('offset'), $start, $end, $today);
            $holidays = collect($client->holidays($token, $profile['province_code'], $profile['regency_code']))->keyBy('date');
            $days = [];
            $work = [];
            for ($day = $from; $day->lte($to); $day = $day->addDay()) {
                $key = $day->toDateString();
                if (isset($input['date']) && $input['date'] !== $key) {
                    continue;
                }
                $reason = match (true) {
                    ($start && $key < $start) || ($end && $key > $end) => 'outside',
                    $day->gt($today) => 'future',
                    $holidays->has($key) => 'holiday',
                    $calendar->isOffDay($day, $profile['off_days']) => 'off',
                    default => null,
                };
                $days[$key] = ['date' => $key, 'reason' => $reason, 'holiday' => data_get($holidays->get($key), 'name')];
                if ($reason === null) {
                    $work[] = $key;
                }
            }
            abort_if($days === [], 422);
            $logs = [];
            if ($work !== []) {
                $logs = isset($input['date']) ? [$work[0] => $client->dailyLogs($token, $work[0], $participant)]
                    : $client->dailyLogsForDates($token, $participant, $work);
            }
            foreach ($work as $key) {
                $items = [];
                foreach ($logs[$key] ?? [] as $row) {
                    if (($row['participant_id'] ?? null) !== $participant || substr((string) ($row['date'] ?? ''), 0, 10) !== $key) {
                        continue;
                    }
                    $items[] = array_filter(array_intersect_key($row, array_flip(['state', 'activity_log', 'lesson_learned', 'obstacles'])), 'is_string');
                }
                $days[$key]['state'] = $items[0]['state'] ?? 'EMPTY';
                if (isset($input['date'])) {
                    $days[$key]['logs'] = $items;
                }
            }

            return response()->json(['data' => array_values($days)]);
        } catch (MagangHubUnauthorizedException) {
            MagangHubConnection::query()->whereKey($connection->id)->where('access_token', $connection->getRawOriginal('access_token'))->delete();
            abort(409);
        } catch (ConnectionException) {
            abort(503);
        }
    }

    public function sudoku(Request $request): JsonResponse
    {
        $request->validate(['type' => 'sometimes|in:single,total', 'page' => 'sometimes|integer|min:1|max:1000000']);
        $single = $request->input('type') === 'single';
        $rows = DB::table('sudoku_games')->join('users', 'users.id', '=', 'sudoku_games.user_id')
            ->where('sudoku_games.status', 'completed')->select('users.id as user_id', 'users.name')
            ->selectRaw('SUM(sudoku_games.score) as total_score, MAX(sudoku_games.score) as best_score, COUNT(*) as games_played')
            ->groupBy('users.id', 'users.name')->orderByDesc($single ? 'best_score' : 'total_score')
            ->orderByDesc($single ? 'total_score' : 'best_score')->orderBy('users.name')->orderBy('users.id')->paginate(20);

        return response()->json(['data' => $rows->items(), 'meta' => ['page' => $rows->currentPage(), 'total' => $rows->total(), 'per_page' => 20, 'last_page' => $rows->lastPage()]]);
    }
}
