<?php

namespace App\Livewire;

use App\Models\BloomGameSetting;
use App\Models\BloomGardenSave;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.game')]
#[Title('Bloom Garden')]
class BloomGame extends Component
{
    public function saveProgress(string $gameStateJson): void
    {
        if (strlen($gameStateJson) > 1_000_000) {
            throw ValidationException::withMessages(['gameState' => __('ui.bloom_save_failed')]);
        }

        try {
            $gameState = json_decode($gameStateJson, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages(['gameState' => __('ui.bloom_save_failed')]);
        }

        if (! is_array($gameState)) {
            throw ValidationException::withMessages(['gameState' => __('ui.bloom_save_failed')]);
        }

        $validated = Validator::make(['gameState' => $gameState], [
            'gameState' => ['required', 'array'],
            'gameState.coins' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'gameState.totalCoinsEarned' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'gameState.season' => ['required', 'array'],
            'gameState.season.coinsEarned' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'gameState.season.startedAt' => ['nullable', 'integer', 'min:0'],
            'gameState.fragments' => ['sometimes', 'integer', 'min:0', 'max:1000000000'],
            'gameState.xpCrates' => ['sometimes', 'integer', 'min:0', 'max:1000000000'],
            'gameState.activeField' => ['sometimes', 'integer', 'between:0,1'],
            'gameState.fields' => ['sometimes', 'array'],
            'gameState.fields.*' => ['array'],
            'gameState.inventory' => ['sometimes', 'array'],
            'gameState.favorites' => ['sometimes', 'array'],
            'gameState.autoSeller' => ['sometimes', 'boolean'],
            'gameState.hasAutoSeller' => ['sometimes', 'boolean'],
            'gameState.shopState' => ['sometimes', 'array'],
            'gameState.keys' => ['sometimes', 'integer', 'min:0', 'max:1000000000'],
            'gameState.quests' => ['sometimes', 'array'],
            'gameState.pass' => ['sometimes', 'array'],
            'gameState.wheel' => ['sometimes', 'array'],
        ])->validate();

        $gameState = $validated['gameState'];
        $user = Auth::user();
        $photoUrl = $user->profile_photo_path
            ? route('profile.photo.show', ['path' => $user->profile_photo_path])
            : null;

        BloomGardenSave::query()->updateOrCreate(
            ['user_id' => Auth::id()],
            [
                'game_state' => $gameState,
                'profile' => ['name' => $user->name, 'photoUrl' => $photoUrl],
                'nickname' => Str::limit($user->name, 24, ''),
                'total_coins_earned' => (int) $gameState['totalCoinsEarned'],
                'season_coins_earned' => (int) $gameState['season']['coinsEarned'],
                'season_started_at' => (int) ($gameState['season']['startedAt'] ?? 0),
            ],
        );
    }

    /** @return list<array{nickname: string, emoji: string, coins: int, isMe: bool}> */
    public function getLeaderboard(string $period): array
    {
        abort_unless(in_array($period, ['season', 'global'], true), 403);

        $metric = $period === 'season' ? 'season_coins_earned' : 'total_coins_earned';
        $currentUserId = (int) Auth::id();

        $players = DB::table('bloom_garden_saves')
            ->join('users', 'users.id', '=', 'bloom_garden_saves.user_id')
            ->select('bloom_garden_saves.user_id', 'users.name', 'users.profile_photo_path')
            ->addSelect("bloom_garden_saves.{$metric} as coins")
            ->orderByDesc("bloom_garden_saves.{$metric}")
            ->orderBy('users.name')
            ->limit(50)
            ->get();

        $rankedUserIds = array_map('intval', $players->pluck('user_id')->all());

        if (! in_array($currentUserId, $rankedUserIds, true)) {
            $ownSave = DB::table('bloom_garden_saves')
                ->join('users', 'users.id', '=', 'bloom_garden_saves.user_id')
                ->select('bloom_garden_saves.user_id', 'users.name', 'users.profile_photo_path')
                ->addSelect("bloom_garden_saves.{$metric} as coins")
                ->where('bloom_garden_saves.user_id', $currentUserId)
                ->first();

            if ($ownSave) {
                $players->push($ownSave);
            }
        }

        $rankedPlayers = $players
            ->sortByDesc('coins')
            ->values()
            ->map(fn ($player): array => [
                'nickname' => (string) $player->name,
                'avatarUrl' => $player->profile_photo_path
                    ? route('profile.photo.show', ['path' => $player->profile_photo_path])
                    : null,
                'emoji' => '🌸',
                'coins' => (int) $player->coins,
                'isMe' => (int) $player->user_id === $currentUserId,
            ])
            ->all();

        return array_values($rankedPlayers);
    }

    public function render(): View
    {
        $save = BloomGardenSave::query()->where('user_id', Auth::id())->first();
        $locale = in_array(app()->getLocale(), ['id', 'en', 'ja'], true) ? app()->getLocale() : 'id';
        $uiTranslations = require lang_path($locale.'/ui.php');

        return view('livewire.bloom-game', [
            'gameState' => $save->game_state ?? [],
            'gameSettings' => array_replace_recursive(config('bloom-game'), BloomGameSetting::current()),
            'saveUpdatedAt' => $save?->updated_at?->getTimestampMs() ?? 0,
            'userId' => (int) Auth::id(),
            'accountName' => Auth::user()->name,
            'accountPhotoUrl' => Auth::user()->profile_photo_path
                ? route('profile.photo.show', ['path' => Auth::user()->profile_photo_path])
                : null,
            'bloomTranslations' => [
                'keys' => array_merge(
                    __('ui.bloom'),
                    array_combine(
                        array_map(fn (string $key): string => 'msg_'.$key, array_keys($uiTranslations['bloom_messages'] ?? [])),
                        array_values($uiTranslations['bloom_messages'] ?? []),
                    ) ?: [],
                    array_combine(
                        array_map(fn (string $key): string => 'static_'.$key, array_keys($uiTranslations['bloom_static'] ?? [])),
                        array_values($uiTranslations['bloom_static'] ?? []),
                    ) ?: [],
                    $uiTranslations['bloom_text'] ?? [],
                    [
                        'field_one' => __('ui.bloom_field_one'),
                        'field_two' => __('ui.bloom_field_two'),
                        'auto' => __('ui.bloom_auto'),
                    ],
                ),
                'text' => array_merge(
                    $uiTranslations['bloom_text_sources'] ?? [],
                ),
            ],
        ]);
    }
}
