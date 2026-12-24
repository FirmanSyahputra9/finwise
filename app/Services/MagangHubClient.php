<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MagangHubClient
{
    private const API = 'https://monev-api.maganghub.kemnaker.go.id/api/v1';

    private const BUILD_ID = '5554ff014eccd220f80524df263ae513d8ce1e25-production';

    /** @return array{access_token: string, token_type: string} */
    public function login(string $username, string $password): array
    {
        $init = Http::withHeaders([
            'Origin' => 'https://monev.maganghub.kemnaker.go.id', 'Referer' => 'https://monev.maganghub.kemnaker.go.id/',
            'X-Frontend-Build-ID' => self::BUILD_ID,
        ])
            ->withOptions(['allow_redirects' => false])->get(self::API.'/auth/login');
        $monevCookies = $this->cookies($init);
        $body = trim($init->body());
        $loginUrl = $init->header('Location')
            ?: (str_starts_with($body, 'https://') ? $body : (data_get($init->json(), 'data.url') ?? data_get($init->json(), 'url')));
        if (! $loginUrl || parse_url($loginUrl, PHP_URL_SCHEME) !== 'https' || parse_url($loginUrl, PHP_URL_HOST) !== 'account.kemnaker.go.id') {
            throw new RuntimeException(__('ui.maganghub_error_start'));
        }

        [$page, $accountCookies] = $this->loginPage($loginUrl);
        $csrf = preg_match('/<meta\s+name=["\']csrf-token["\']\s+content=["\']([^"\']+)/i', $page, $matches) ? $matches[1] : null;
        if (! $csrf) {
            throw new RuntimeException(__('ui.maganghub_error_sso_page'));
        }

        $response = Http::withHeaders([
            'Accept' => 'application/json', 'Content-Type' => 'application/json', 'X-CSRF-TOKEN' => $csrf,
            'X-Requested-With' => 'XMLHttpRequest', 'Cookie' => $accountCookies,
            'Origin' => 'https://account.kemnaker.go.id', 'Referer' => $loginUrl,
        ])->post('https://account.kemnaker.go.id/auth/login', ['username' => $username, 'password' => $password]);

        $callback = data_get($response->json(), 'data.redirect_uri') ?? data_get($response->json(), 'redirect_uri');
        if (! $response->successful()) {
            throw new RuntimeException(__('ui.maganghub_error_login'));
        }
        $accountCookies = $this->mergeCookies($accountCookies, $this->cookies($response));

        if (! is_string($callback) || ! str_contains($callback, 'code=')) {
            $authorize = Http::withOptions(['allow_redirects' => false])->withHeaders([
                'Cookie' => $accountCookies, 'Referer' => $loginUrl,
                'Origin' => 'https://account.kemnaker.go.id',
            ])->get($loginUrl);
            $accountCookies = $this->mergeCookies($accountCookies, $this->cookies($authorize));
            $callback = $authorize->header('Location');

            if (! $callback && str_contains($authorize->body(), 'auth-authorize')) {
                $authorized = Http::withHeaders([
                    'Accept' => 'application/json', 'Content-Type' => 'application/json', 'X-CSRF-TOKEN' => $csrf,
                    'X-Requested-With' => 'XMLHttpRequest', 'Cookie' => $accountCookies,
                    'Origin' => 'https://account.kemnaker.go.id', 'Referer' => $loginUrl,
                ])->post('https://account.kemnaker.go.id/auth', []);
                $accountCookies = $this->mergeCookies($accountCookies, $this->cookies($authorized));
                $callback = data_get($authorized->json(), 'data.redirect_uri') ?? data_get($authorized->json(), 'redirect_uri');
            }
        }
        if (! is_string($callback) || ! str_contains($callback, 'code=')) {
            throw new RuntimeException(__('ui.maganghub_error_authorize'));
        }

        parse_str((string) parse_url($callback, PHP_URL_QUERY), $query);
        if (! filled($query['code'] ?? null) || ! filled($query['state'] ?? null)) {
            throw new RuntimeException('Respons login tidak memuat kode otorisasi Monev.');
        }

        $tokenResponse = Http::withHeaders([
            'Origin' => 'https://monev.maganghub.kemnaker.go.id', 'Referer' => 'https://monev.maganghub.kemnaker.go.id/',
            'X-Frontend-Build-ID' => self::BUILD_ID, 'Cookie' => $monevCookies,
        ])
            ->get(self::API.'/auth/login/callback', ['code' => $query['code'], 'state' => $query['state']]);
        $token = data_get($tokenResponse->json(), 'data.access_token') ?? data_get($tokenResponse->json(), 'access_token');
        if (! $tokenResponse->successful() || ! is_string($token)) {
            throw new RuntimeException(__('ui.maganghub_error_token'));
        }

        return ['access_token' => $token, 'token_type' => data_get($tokenResponse->json(), 'data.token_type', 'Bearer')];
    }

    private function cookies(Response $response): string
    {
        return collect($response->headers())->filter(fn ($value, $key) => strtolower($key) === 'set-cookie')
            ->flatten()->map(fn ($cookie) => Str::before($cookie, ';'))->implode('; ');
    }

    private function mergeCookies(string $current, string $new): string
    {
        $cookies = [];
        foreach (array_filter(explode(';', $current.';'.$new)) as $cookie) {
            [$name, $value] = array_pad(explode('=', trim($cookie), 2), 2, '');
            if ($name !== '') {
                $cookies[$name] = $value;
            }
        }

        return collect($cookies)->map(fn ($value, $name) => $name.'='.$value)->implode('; ');
    }

    /** @return array{string, string} */
    private function loginPage(string $url): array
    {
        $cookies = [];
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $cookieHeader = collect($cookies)->map(fn ($value, $name) => $name.'='.$value)->implode('; ');
            $response = Http::withOptions(['allow_redirects' => false])->withHeaders([
                'Cookie' => $cookieHeader, 'Referer' => 'https://monev.maganghub.kemnaker.go.id/',
            ])->get($url);
            foreach ($response->headers() as $header => $values) {
                if (strtolower($header) !== 'set-cookie') {
                    continue;
                }
                foreach ((array) $values as $cookie) {
                    [$pair] = explode(';', $cookie, 2);
                    [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
                    if ($name !== '') {
                        $cookies[$name] = $value;
                    }
                }
            }

            $location = $response->header('Location');
            if (! $location || $response->status() < 300 || $response->status() >= 400) {
                return [$response->body(), collect($cookies)->map(fn ($value, $name) => $name.'='.$value)->implode('; ')];
            }

            $url = str_starts_with($location, 'http') ? $location : 'https://account.kemnaker.go.id'.(str_starts_with($location, '/') ? '' : '/').$location;
            if (parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_HOST) !== 'account.kemnaker.go.id') {
                throw new RuntimeException(__('ui.maganghub_error_sso_page'));
            }
        }

        throw new RuntimeException(__('ui.maganghub_error_sso_page'));
    }

    public function participantId(string $token): ?string
    {
        return $this->participantProfile($token)['participant_id'];
    }

    /** @return array{participant_id: string|null, name: string|null, internship_start_date: string|null, internship_end_date: string|null, province_code: string|null, regency_code: string|null, off_days: list<string>} */
    public function participantProfile(string $token): array
    {
        $response = Http::withToken($token)->timeout(8)->get(self::API.'/users/me');
        $this->throwIfUnauthorized($response);
        if (! $response->successful()) {
            return ['participant_id' => null, 'name' => null, 'internship_start_date' => null, 'internship_end_date' => null, 'province_code' => null, 'regency_code' => null, 'off_days' => ['SATURDAY', 'SUNDAY']];
        }

        $profile = $response->json('data', $response->json());
        $participantId = null;

        foreach (['id', 'participant_id', 'participantId', 'participant.id', 'participant.uuid', 'internship.participant_id', 'program_participant_id'] as $path) {
            $id = data_get($profile, $path);
            if (is_string($id) && Str::isUuid($id)) {
                $participantId = $id;
                break;
            }
        }

        $offDays = data_get($profile, 'off_days', []);
        $offDays = is_array($offDays)
            ? array_values(array_filter($offDays, fn (mixed $day): bool => is_string($day) && in_array(strtoupper($day), ['MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY', 'SUNDAY'], true)))
            : [];

        return [
            'participant_id' => $participantId,
            'name' => is_string(data_get($profile, 'name')) && trim(data_get($profile, 'name')) !== '' ? trim(data_get($profile, 'name')) : null,
            'internship_start_date' => $this->profileDate(data_get($profile, 'internship_start_date')),
            'internship_end_date' => $this->profileDate(data_get($profile, 'internship_end_date')),
            'province_code' => is_string(data_get($profile, 'internship_location_province_code')) ? data_get($profile, 'internship_location_province_code') : null,
            'regency_code' => is_string(data_get($profile, 'internship_location_regency_code')) ? data_get($profile, 'internship_location_regency_code') : null,
            'off_days' => $offDays === [] ? ['SATURDAY', 'SUNDAY'] : array_map('strtoupper', $offDays),
        ];
    }

    private function profileDate(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return list<array<string, mixed>> */
    public function dailyLogs(string $token, string $date, ?string $participantId): array
    {
        $params = ['date' => $date, 'limit' => 100];
        if ($participantId) {
            $params['participant_id'] = $participantId;
        }

        $response = Http::withToken($token)->get(self::API.'/daily-logs', $params);
        $this->throwIfUnauthorized($response);
        if (! $response->successful()) {
            throw new RuntimeException(__('ui.maganghub_daily_log_error'));
        }

        return $this->filterDailyLogRows($response->json('data', []), $date, $participantId);
    }

    /** @param list<string> $dates
     * @return array<string, list<array<string, mixed>>>
     */
    public function dailyLogsForDates(string $token, ?string $participantId, array $dates): array
    {
        if ($dates === []) {
            return [];
        }

        $dailyLogsByDate = [];
        $uniqueDates = array_values(array_unique($dates));
        foreach (array_chunk($uniqueDates, 8) as $dateChunk) {
            $responses = Http::pool(function (Pool $pool) use ($token, $participantId, $dateChunk) {
                $requests = [];
                foreach ($dateChunk as $date) {
                    $params = ['date' => $date, 'limit' => 100];
                    if ($participantId) {
                        $params['participant_id'] = $participantId;
                    }
                    $requests[$date] = $pool->as($date)->withToken($token)->timeout(8)->get(self::API.'/daily-logs', $params);
                }

                return $requests;
            });

            foreach ($dateChunk as $date) {
                $response = $responses[$date] ?? null;
                if ($response instanceof Response) {
                    $this->throwIfUnauthorized($response);
                }
                if (! $response instanceof Response || ! $response->successful()) {
                    throw new RuntimeException(__('ui.maganghub_daily_log_error'));
                }

                $dailyLogsByDate[$date] = $this->filterDailyLogRows($response->json('data', []), $date, $participantId);
            }
        }

        return $dailyLogsByDate;
    }

    /** @return list<array<string, mixed>> */
    private function filterDailyLogRows(mixed $rows, string $date, ?string $participantId): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $dailyLogs = [];
        foreach ($rows as $rawRow) {
            if (! is_array($rawRow)) {
                continue;
            }

            $row = [];
            foreach ($rawRow as $key => $value) {
                if (is_string($key)) {
                    $row[$key] = $value;
                }
            }
            if ($this->profileDate($row['date'] ?? null) !== $date) {
                continue;
            }

            $rowParticipantId = $row['participant_id'] ?? null;
            if ($participantId && is_string($rowParticipantId) && $rowParticipantId !== $participantId) {
                continue;
            }

            $dailyLogs[] = $row;
        }

        return $dailyLogs;
    }

    /** @return list<array{date: string, name: string|null}> */
    public function holidays(string $token, ?string $provinceCode, ?string $regencyCode): array
    {
        $response = Http::withToken($token)->timeout(8)->get(self::API.'/holidays', ['page' => 1, 'limit' => 100]);
        $this->throwIfUnauthorized($response);
        if (! $response->successful()) {
            throw new RuntimeException(__('ui.maganghub_daily_log_error'));
        }

        $rows = $response->json('data', []);
        if (! is_array($rows)) {
            return [];
        }

        $holidays = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $scope = strtoupper((string) ($row['scope'] ?? $row['type'] ?? ''));
            $appliesToParticipant = match ($scope) {
                'NATIONAL' => true,
                'PROVINCE' => $provinceCode !== null && (string) ($row['province_code'] ?? '') === $provinceCode,
                'REGENCY' => $regencyCode !== null && (string) ($row['regency_code'] ?? '') === $regencyCode,
                default => false,
            };
            if (! $appliesToParticipant) {
                continue;
            }

            $date = null;
            foreach (['date', 'holiday_date'] as $key) {
                $date = $this->profileDate($row[$key] ?? null);
                if ($date) {
                    break;
                }
            }
            if ($date) {
                $name = $row['name'] ?? $row['title'] ?? $row['description'] ?? null;
                $holidays[] = ['date' => $date, 'name' => is_string($name) ? $name : null];
            }
        }

        return $holidays;
    }

    private function throwIfUnauthorized(Response $response): void
    {
        $message = $response->json('message');
        $messageExplicitlyRejectsAuthorization = is_string($message)
            && preg_match('/unauthori[sz]ed|not authorized|no authority/i', $message) === 1;

        if ($response->status() === 401 || $messageExplicitlyRejectsAuthorization) {
            throw new MagangHubUnauthorizedException('MagangHub rejected the access token.');
        }
    }
}
