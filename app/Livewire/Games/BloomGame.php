<?php

namespace App\Livewire\Games;

use App\Models\BloomFantasySave;
use App\Models\BloomGameSetting;
use App\Models\BloomGardenSave;
use App\Models\User;
use App\Services\BloomLeaderboardService;
use App\Services\BloomProgressService;
use Illuminate\Support\Facades\Auth;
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
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        app(BloomProgressService::class)->save($user, $gameStateJson);
    }

    /** @return list<array{nickname: string, emoji: string, coins: int, isMe: bool}> */
    public function getLeaderboard(string $period): array
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return app(BloomLeaderboardService::class)->get($user, $period);
    }

    public function render(): View
    {
        $save = BloomGardenSave::query()->where('user_id', Auth::id())->first();
        $fantasySave = BloomFantasySave::query()->where('user_id', Auth::id())->first();
        $gameState = $save->game_state ?? [];
        $gameState['fantasy'] = $fantasySave->fantasy_state ?? $gameState['fantasy'] ?? $this->defaultFantasyState();
        $locale = in_array(app()->getLocale(), ['id', 'en', 'ja'], true) ? app()->getLocale() : 'id';
        $uiTranslations = require lang_path($locale.'/ui.php');

        return view('livewire.games.bloom-game', [
            'gameState' => $gameState,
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
                        array_map(fn (string|int $key): string => 'msg_'.$key, array_keys($uiTranslations['bloom_messages'] ?? [])),
                        array_values($uiTranslations['bloom_messages'] ?? []),
                    ) ?: [],
                    array_combine(
                        array_map(fn (string|int $key): string => 'static_'.$key, array_keys($uiTranslations['bloom_static'] ?? [])),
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

    /** @return array{hunts: int, lastHuntAt: int, creatures: array<string, int>, levels: array<string, int>, skillLevels: array<string, int>, attributes: array<string, array<string, int>>, party: list<string>, wins: int, essence: int, buff: null, battle: null} */
    private function defaultFantasyState(): array
    {
        return [
            'hunts' => 0,
            'lastHuntAt' => 0,
            'creatures' => [],
            'levels' => [],
            'skillLevels' => [],
            'attributes' => [],
            'party' => [],
            'wins' => 0,
            'essence' => 0,
            'buff' => null,
            'battle' => null,
        ];
    }
}
