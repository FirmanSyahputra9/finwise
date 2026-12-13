<?php

use App\Livewire\BloomGame;
use App\Models\BloomFantasySave;
use App\Models\BloomGardenSave;
use App\Models\User;
use Livewire\Livewire;

function bloomPayload(int $coins, int $totalCoins, int $seasonCoins): string
{
    return json_encode([
        'coins' => $coins,
        'totalCoinsEarned' => $totalCoins,
        'season' => ['coinsEarned' => $seasonCoins, 'startedAt' => 1_800_000_000_000],
        'fields' => [],
        'inventory' => [],
    ], JSON_THROW_ON_ERROR);
}

it('lists Bloom Garden in More and renders its Blade game with the database account profile', function () {
    $player = User::factory()->create([
        'name' => 'Nama Akun',
        'profile_photo_path' => 'profile-photos/account.webp',
    ]);
    $this->actingAs($player);

    $this->get(route('more'))
        ->assertOk()
        ->assertSee(route('bloom'))
        ->assertSee('data-game-icon="bloom"', false)
        ->assertSee(__('ui.bloom_game'))
        ->assertSee('launchGame($event)', false);

    $this->get(route('bloom'))
        ->assertOk()
        ->assertSee('<title>Bloom Garden · finWise</title>', false)
        ->assertSee('app-shell relative mx-auto min-h-dvh max-w-[430px] bg-main shadow-xl', false)
        ->assertSee('id="bloom-game-component"', false)
        ->assertSee('wire:ignore', false)
        ->assertSee('data-user-id=', false)
        ->assertSee('data-account-name="Nama Akun"', false)
        ->assertSee('data-account-photo-url="'.route('profile.photo.show', ['path' => $player->profile_photo_path]).'"', false)
        ->assertDontSee('profile-nickname', false)
        ->assertDontSee('avatar-file-input', false)
        ->assertDontSee('profile-save-btn', false)
        ->assertSee('onclick="openLeaderboard()"', false)
        ->assertSee('id="leaderboard-fab"', false)
        ->assertSee('app/games/bloom/bloom-game.css', false)
        ->assertSee('app/games/bloom/bloom-game.js', false)
        ->assertDontSee('<iframe', false);

    $this->get(route('bloom', ['game_launch' => '1', 'game_icon' => 'bloom']))
        ->assertOk()
        ->assertSee('class="game-launch-icon-tile grid place-items-center"', false);
});

it('provides Bloom interface translations for each supported application locale', function () {
    $player = User::factory()->create();
    expect(preg_match('/\p{Cyrillic}/u', file_get_contents(public_path('app/games/bloom/bloom-game.js'))))->toBe(0)
        ->and(preg_match('/\p{Cyrillic}/u', file_get_contents(resource_path('views/livewire/bloom-game.blade.php'))))->toBe(0)
        ->and(preg_match('/\p{Cyrillic}/u', file_get_contents(public_path('app/games/bloom/bloom-game.css'))))->toBe(0);
    $translations = [
        'id' => ['Kebun', 'Panen semua', 'Jual hasil panen ini?', 'Panen hasil', '🌸 Bloom v0.5! 🌱 Garden Pass ada di menu kiri, 🎡💠 tersedia di Toko.'],
        'en' => ['Garden beds', 'Harvest all', 'Sell this crop?', null, null],
        'ja' => ['畑', 'すべて収穫', 'この作物を売りますか？', '作物を収穫', '🌸 Bloom v0.5！🌱 Garden Passは左のメニュー、🎡💠はショップにあります。'],
    ];

    foreach ($translations as $locale => [$beds, $harvest, $sellPrompt, $collectQuest, $welcomeToast]) {
        app()->setLocale($locale);
        $response = $this->actingAs($player)->withSession(['locale' => $locale])->get(route('bloom'))
            ->assertOk()
            ->assertSee('data-locale="'.$locale.'"', false)
            ->assertSee($beds, false)
            ->assertSee($harvest, false)
            ->assertSee($sellPrompt, false);

        if ($collectQuest !== null) {
            $response->assertSee($collectQuest, false);
        }

        if ($welcomeToast !== null) {
            $response->assertSee($welcomeToast, false);
        }

    }
});

it('uses named locale keys for Bloom field and tool labels', function () {
    $view = file_get_contents(resource_path('views/livewire/bloom-game.blade.php'));

    expect($view)
        ->toContain("__('ui.bloom.beds')")
        ->toContain("__('ui.bloom_field_one')")
        ->toContain("__('ui.bloom_field_two')")
        ->toContain("__('ui.bloom.tools')")
        ->toContain("__('ui.bloom.water_can')")
        ->toContain("__('ui.bloom.shovel')")
        ->toContain("__('ui.bloom.collect_all')")
        ->toContain("__('ui.bloom_sell_prompt')")
        ->toContain("__('ui.bloom.tap_crate')")
        ->toContain("__('ui.bloom.understood')")
        ->not->toContain('Garden beds</div>')
        ->not->toContain('>Field 1</button>')
        ->not->toContain('Sell this crop?</div>');

    foreach (['id', 'en', 'ja'] as $locale) {
        $translations = require lang_path($locale.'/ui.php');
        expect($translations['bloom_field_one'])->not->toBeEmpty()
            ->and($translations['bloom_field_two'])->not->toBeEmpty()
            ->and($translations['bloom_auto'])->not->toBeEmpty()
            ->and($translations['bloom_sell_prompt'])->not->toBeEmpty();
    }
});

it('provides a locale entry for every named Bloom message used by JavaScript', function () {
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));
    preg_match_all("/bloomT\('((?:msg|static)_[a-z0-9_]+)'/", $script, $matches);
    $usedKeys = array_unique($matches[1]);

    foreach (['id', 'en', 'ja'] as $locale) {
        $translations = require lang_path($locale.'/ui.php');
        $availableKeys = [
            ...array_map(fn ($key) => 'msg_'.$key, array_keys($translations['bloom_messages'] ?? [])),
            ...array_map(fn ($key) => 'static_'.$key, array_keys($translations['bloom_static'] ?? [])),
        ];

        expect(array_diff($usedKeys, $availableKeys))->toBeEmpty();
    }
});

it('localizes Garden Pass crate names with named locale keys', function () {
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));

    expect($script)
        ->toContain("free:['📦','static_pass_free_crate']")
        ->toContain("paid:['🎁','static_pass_paid_crate']")
        ->toContain("xp:['🪅','static_pass_xp_crate']")
        ->toContain('const rewardLabel = r.labelKey ? bloomT(r.labelKey) : r.label;')
        ->not->toContain("paid:['🎁','Paid Crate']");

    $expected = [
        'id' => ['Peti gratis', 'Peti berbayar', 'Peti XP'],
        'en' => ['Free Crate', 'Paid Crate', 'XP Crate'],
        'ja' => ['無料ボックス', '有料ボックス', 'XPボックス'],
    ];

    foreach ($expected as $locale => [$free, $paid, $xp]) {
        $translations = require lang_path($locale.'/ui.php');

        expect($translations['bloom_static']['pass_free_crate'])->toBe($free)
            ->and($translations['bloom_static']['pass_paid_crate'])->toBe($paid)
            ->and($translations['bloom_static']['pass_xp_crate'])->toBe($xp);
    }
});

it('applies validated admin game settings to Bloom mechanics before loading a save', function () {
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));
    $view = file_get_contents(resource_path('views/livewire/bloom-game.blade.php'));

    expect($view)->toContain('data-game-settings=')
        ->and($script)->toContain('function applyBloomAdminSettings()')
        ->toContain('applyBloomAdminSettings();')
        ->toContain('settings.plants')
        ->toContain('settings.crates')
        ->toContain('settings.questTargets')
        ->toContain('settings.pass.freeRewards')
        ->toContain('settings.wheel.paidSpinCost');
});

it('repairs saved quest icons and descriptions from the current quest templates', function () {
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));

    expect($script)
        ->toContain("icon:'🧺'")
        ->toContain("icon:'🌱'")
        ->toContain("icon:'💰'")
        ->toContain("icon:'📦'")
        ->toContain("icon:'🛠️'")
        ->toContain("icon:'🎡'")
        ->toContain("icon:'🎫'")
        ->toContain('function normalizeStoredQuestPresentation()')
        ->toContain('return { ...quest, icon: template.icon, desc: template.mk(target), target };')
        ->toContain('normalizeStoredQuestPresentation();')
        ->toContain('const icon = template?.icon || q.icon || \'🌱\';');
});

it('uses named keys for Bloom copy catalogs in every locale', function () {
    $catalogues = [];

    foreach (['id', 'en', 'ja'] as $locale) {
        $catalogue = require lang_path($locale.'/ui.php');
        $catalogues[$locale] = $catalogue;

        expect(array_keys($catalogue['bloom_text']))
            ->each->toMatch('/^bloom_text_[a-z0-9_]+_[a-f0-9]{8}$/')
            ->and(array_keys($catalogue['bloom_text_sources']))
            ->toEqualCanonicalizing(array_keys($catalogue['bloom_text']))
            ->and($catalogue)->not->toHaveKey('bloom_text_extra')
            ->and($catalogue)->not->toHaveKey('bloom_text_runtime');
    }

    expect(array_keys($catalogues['id']['bloom_text']))
        ->toEqualCanonicalizing(array_keys($catalogues['en']['bloom_text']))
        ->toEqualCanonicalizing(array_keys($catalogues['ja']['bloom_text']))
        ->and(file_get_contents(public_path('app/games/bloom/bloom-game.js')))
        ->not->toContain('bloomTextMap');
});

it('keeps the collect-all basket emoji rendered by Blade', function () {
    $view = file_get_contents(resource_path('views/livewire/bloom-game.blade.php'));
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));

    expect($view)
        ->toContain('<button id="collect-all-btn" onclick="collectAll()">🧺 {{ __(\'ui.bloom.collect_all\') }}</button>')
        ->and($script)
        ->not->toContain("'collect-all-btn': 'collect_all'");
});

it('keeps the garden seedling emoji rendered by Blade', function () {
    $view = file_get_contents(resource_path('views/livewire/bloom-game.blade.php'));
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));

    expect($view)
        ->toContain('<div class="section-label">🌱 {{ __(\'ui.bloom.beds\') }}</div>')
        ->and($script)
        ->not->toContain("'#main-content > div:nth-child(1) .section-label', 'beds'");
});

it('keeps the Bloom header visible without a hidden ready state', function () {
    $styles = file_get_contents(public_path('app/games/bloom/bloom-game.css'));
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));

    expect($styles)
        ->not->toContain('#topbar:not(.is-ready)')
        ->and($script)->not->toContain("document.getElementById('topbar')?.classList.add('is-ready')");
});

it('removes the Bloom update compensation card and claim action', function () {
    $gameScript = file_get_contents(public_path('app/games/bloom/bloom-game.js'));
    $gameView = file_get_contents(resource_path('views/livewire/bloom-game.blade.php'));
    $gameStyles = file_get_contents(public_path('app/games/bloom/bloom-game.css'));

    expect($gameScript)
        ->not->toContain('renderCompensationCard')
        ->not->toContain('claimCompensation')
        ->not->toContain('Gift for update v0.4!')
        ->and($gameView)->not->toContain('shop-compensation-wrap')
        ->and($gameStyles)->not->toContain('shop-compensation-card');
});

it('formats Bloom countdowns with localized hour and second units', function () {
    $gameScript = file_get_contents(public_path('app/games/bloom/bloom-game.js'));

    expect($gameScript)
        ->toContain("if (locale === 'id')")
        ->toContain('`${hours}j ${minutes}m`')
        ->toContain('return `${s} dtk`;')
        ->toContain("if (locale === 'ja')")
        ->toContain('`${s}s`')
        ->toContain('bloomTextSources')
        ->not->toContain('source.replace(/^In')
        ->not->toContain("+'with'");
});

it('keeps Bloom shop and leaderboard panels scrollable', function () {
    $styles = file_get_contents(public_path('app/games/bloom/bloom-game.css'));

    expect($styles)
        ->toContain('position: relative; width: min(100%, 430px); max-width: 430px;')
        ->toContain('position: absolute; top: 0; height: 100%; width: 100%; max-width: 430px;')
        ->toContain('.side-btn {')
        ->toContain('position: absolute; top: 50%; z-index: 50;')
        ->toContain('#pass-fab {')
        ->toContain('position: absolute; left: 0; top: 68px; z-index: 40;')
        ->toContain('.panel-body {')
        ->toContain('#lb-list-body {')
        ->toContain('#pass-track-scroll {')
        ->toContain('overflow-y: auto')
        ->toContain('touch-action: pan-y')
        ->not->toContain('.panel-:scope')
        ->not->toContain('#lb-list-:scope');
});

it('puts Bloom weather in the former clock position and Garden Pass below the field tabs', function () {
    $view = file_get_contents(resource_path('views/livewire/bloom-game.blade.php'));
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));

    expect($view)
        ->toContain('<div id="weather-pill"')
        ->not->toContain('id="clock-display"')
        ->not->toContain('<div id="clock-display">')
        ->and(strpos($view, 'id="field-tabs"'))
        ->toBeLessThan(strpos($view, 'id="pass-fab"'))
        ->and(strpos($view, 'id="pass-fab"'))
        ->toBeLessThan(strpos($view, 'id="garden-grid"'))
        ->and(strpos($view, 'id="pass-fab"'))
        ->toBeLessThan(strpos($view, 'id="leaderboard-fab"'))
        ->and(strpos($view, 'id="leaderboard-fab"'))
        ->toBeLessThan(strpos($view, 'id="garden-grid"'))
        ->and(file_get_contents(public_path('app/games/bloom/bloom-game.css')))
        ->toContain('#garden-section { position: relative; }')
        ->and($script)
        ->not->toContain('passFab.offsetHeight')
        ->not->toContain('function tickClock()');
});

it('shows the inventory in a compact popover whose icon follows the selected seed', function () {
    $styles = file_get_contents(public_path('app/games/bloom/bloom-game.css'));
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));
    $view = file_get_contents(resource_path('views/livewire/bloom-game.blade.php'));
    preg_match('/#inventory-panel\s*\{([^}]*)\}/', $styles, $inventoryRule);

    expect($styles)
        ->toContain('#inventory-fab {')
        ->toContain('position: absolute; right: 0; top: calc(50% + 58px - var(--bloom-floating-rise, 0px)); z-index: 50;')
        ->toContain('#inventory-panel {')
        ->toContain('position: absolute; right: 54px; top: var(--bloom-inventory-top, 50%); z-index: 45;')
        ->toContain('var(--bloom-floating-rise, 0px)')
        ->and($inventoryRule[1] ?? '')
        ->not->toContain('overflow-y: auto')
        ->not->toContain('inventory-open #inventory-fab')
        ->not->toContain('inventory-open #shop-arrow-btn')
        ->and($script)
        ->toContain('function toggleInventory()')
        ->toContain('function syncInventoryPanelPosition()')
        ->toContain('const maxPanelBottom = dockTop - 8')
        ->toContain('function fitInventoryControls()')
        ->toContain('const panelHeight = panel.getBoundingClientRect().height')
        ->toContain('fabRect.height / 2 - closeCenterOffset')
        ->toContain('icon.textContent = selectedPlant?.emoji ||')
        ->and($view)
        ->toContain('aria-controls="inventory-panel"')
        ->toContain('id="inventory-grid"')
        ->not->toContain('<div class="section-label">🎒 Inventory</div>');
});

it('caps the shared application shell at the requested 430-pixel layout width', function () {
    expect(file_get_contents(resource_path('css/app.css')))
        ->toContain('.app-shell { width: min(100%, 430px); max-width: 430px;');
});

it('lays out the maximum 20-plot Bloom field in five columns and four rows', function () {
    expect(file_get_contents(public_path('app/games/bloom/bloom-game.js')))
        ->toContain("{ plots: 20, cols: 5, rows: 4, label: '5×4', price: 2000 }");
});

it('lays out the 12-plot Bloom field in three columns and four rows', function () {
    expect(file_get_contents(public_path('app/games/bloom/bloom-game.js')))
        ->toContain("{ plots: 12, cols: 3, rows: 4, label: '3×4', price: 250  }");
});

it('sizes the starting Bloom plots to keep the garden view compact', function () {
    $styles = file_get_contents(public_path('app/games/bloom/bloom-game.css'));
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));

    expect($styles)
        ->toContain('padding: 12px;')
        ->toContain('overflow: hidden;')
        ->toContain('width: min(100%, 300px)')
        ->toContain('padding: 7px 6px 6px;')
        ->toContain('.tool-emoji { font-size: 24px; }')
        ->and($script)
        ->toContain('function fitGardenToViewport()')
        ->toContain('const availableHeight = Math.max(0, main.clientHeight - verticalPadding - fixedContentHeight)')
        ->toContain('window.addEventListener(\'resize\', fitGardenToViewport');
});

it('keeps Bloom tools pinned at the bottom of the game viewport', function () {
    $styles = file_get_contents(public_path('app/games/bloom/bloom-game.css'));
    $view = file_get_contents(resource_path('views/livewire/bloom-game.blade.php'));

    expect($styles)
        ->toContain('#tools-dock {')
        ->toContain('position: relative; z-index: 30; width: 100%; flex-shrink: 0;')
        ->toContain('padding: 10px 0 calc(12px + env(safe-area-inset-bottom));')
        ->toContain('#tools-row { display: flex; gap: 10px; margin-inline: 12px; }')
        ->toContain('width: calc(100% - 24px); margin: 9px 12px 0; padding: 11px;')
        ->and($view)
        ->toContain('<div id="tools-dock">')
        ->toContain('id="btn-water"')
        ->toContain('id="btn-shovel"')
        ->toContain('id="collect-all-btn"');
});

it('saves Bloom progress without allowing the game to change the account profile', function () {
    $player = User::factory()->create([
        'name' => 'Nama Akun',
        'profile_photo_path' => 'profile-photos/account.webp',
    ]);
    $state = json_decode(bloomPayload(125, 900, 340), true, 64, JSON_THROW_ON_ERROR);
    $state['fields'] = [
        ['plots' => array_fill(0, 9, null), 'level' => 0],
        ['plots' => array_fill(0, 9, null), 'level' => 0, 'unlocked' => false],
    ];
    $state['inventory'] = ['seed_lotus' => 5, 'tool_water' => 2];
    $state['favorites'] = ['fruit_mango' => 1];
    $state['quests'] = ['list' => [['id' => 'harvest', 'progress' => 2]], 'bonusClaimed' => false];
    $state['pass'] = ['xp' => 25, 'freeClaimed' => [1], 'paidClaimed' => [], 'paidUnlocked' => false];
    $state['wheel'] = ['spins' => 2, 'lastWin' => ['name' => 'Lotus']];
    $state['fantasy'] = [
        'hunts' => 0,
        'lastHuntAt' => 0,
        'creatures' => [],
        'levels' => [],
        'party' => [],
        'wins' => 0,
        'essence' => 0,
        'buff' => null,
        'battle' => null,
    ];
    $gameState = json_encode($state, JSON_THROW_ON_ERROR);

    Livewire::actingAs($player)
        ->test(BloomGame::class)
        ->call('saveProgress', $gameState, json_encode([
            'nickname' => 'Nama Palsu',
            'avatarDataUrl' => 'data:image/png;base64,ZmFrZQ==',
        ], JSON_THROW_ON_ERROR))
        ->assertHasNoErrors();

    $save = BloomGardenSave::query()->where('user_id', $player->id)->firstOrFail();

    expect($save->game_state)->toEqual($state)
        ->and($save->game_state['coins'])->toBe(125)
        ->and($save->profile)->toBe([
            'name' => 'Nama Akun',
            'photoUrl' => route('profile.photo.show', ['path' => $player->profile_photo_path]),
        ])
        ->and($save->nickname)->toBe('Nama Akun')
        ->and($save->total_coins_earned)->toBe(900)
        ->and($save->season_coins_earned)->toBe(340);

    $this->actingAs($player)->get(route('bloom'))
        ->assertOk()
        ->assertSee('data-bloom-updated-at="', false)
        ->assertSee('data-bloom-state="', false)
        ->assertSee('seed_lotus', false)
        ->assertSee('fruit_mango', false);
});

it('keeps an account-scoped browser recovery snapshot and restores it when newer than the database', function () {
    $gameScript = file_get_contents(public_path('app/games/bloom/bloom-game.js'));
    $gameView = file_get_contents(resource_path('views/livewire/bloom-game.blade.php'));

    expect($gameScript)
        ->toContain('localStorage.setItem(`finwise_bloom_${userId}_v6`')
        ->toContain('localSavedAt > serverSavedAt')
        ->toContain('parsed.gameState')
        ->and($gameView)
        ->toContain('data-bloom-updated-at="{{ $saveUpdatedAt }}"');
});

it('renders the fantasy grove in each locale and persists its validated companion progress', function () {
    $player = User::factory()->create();
    foreach (['id', 'en', 'ja'] as $locale) {
        $translations = require lang_path($locale.'/ui.php');
        expect($translations['bloom_messages']['spirit_grove'])->not->toBeEmpty()
            ->and($translations['bloom_messages']['eat_crop'])->not->toBeEmpty();

        $this->actingAs($player)->withSession(['locale' => $locale])->get(route('bloom'))
            ->assertOk()
            ->assertSee('id="spirit-grove-fab"', false)
            ->assertSee('id="spirit-grove-overlay"', false)
            ->assertSee($translations['bloom_messages']['spirit_grove'], false);
    }

    $state = json_decode(bloomPayload(45, 120, 45), true, flags: JSON_THROW_ON_ERROR);
    $state['fantasy'] = [
        'hunts' => 4,
        'lastHuntAt' => 1_800_000_000_000,
        'creatures' => ['sprout_fox' => 2, 'moon_owl' => 1],
        'party' => ['sprout_fox', 'moon_owl'],
        'wins' => 2,
        'essence' => 3,
        'buff' => ['plant' => 'carrot', 'attack' => 4, 'heal' => 10],
        'battle' => null,
    ];

    Livewire::actingAs($player)->test(BloomGame::class)
        ->call('saveProgress', json_encode($state, JSON_THROW_ON_ERROR))
        ->assertHasNoErrors();

    expect(BloomGardenSave::query()->where('user_id', $player->id)->firstOrFail()->game_state['fantasy'])
        ->toEqual($state['fantasy'])
        ->and(BloomFantasySave::query()->where('user_id', $player->id)->firstOrFail()->fantasy_state)
        ->toEqual($state['fantasy']);
});

it('loads fantasy progress from its dedicated database table as the canonical save', function () {
    $player = User::factory()->create();
    $gardenState = json_decode(bloomPayload(25, 80, 25), true, flags: JSON_THROW_ON_ERROR);
    BloomGardenSave::query()->create([
        'user_id' => $player->id,
        'game_state' => $gardenState,
        'profile' => ['name' => $player->name, 'photoUrl' => null],
        'nickname' => $player->name,
        'total_coins_earned' => 80,
        'season_coins_earned' => 25,
        'season_started_at' => 1_800_000_000_000,
    ]);
    $fantasyState = [
        'hunts' => 17,
        'lastHuntAt' => 1_800_000_000_010,
        'creatures' => ['prism_dragon' => 2],
        'levels' => ['prism_dragon' => 4],
        'party' => ['prism_dragon'],
        'wins' => 9,
        'essence' => 6,
        'buff' => null,
        'battle' => null,
    ];
    BloomFantasySave::query()->create(['user_id' => $player->id, 'fantasy_state' => $fantasyState]);

    Livewire::actingAs($player)->test(BloomGame::class)
        ->assertViewHas('gameState', fn (array $loadedState): bool => $loadedState['fantasy'] === $fantasyState);
});

it('rejects an invalid fantasy party before saving Bloom progress', function () {
    $player = User::factory()->create();
    $state = json_decode(bloomPayload(0, 0, 0), true, flags: JSON_THROW_ON_ERROR);
    $state['fantasy'] = ['party' => ['sprout_fox', 'dew_deer', 'moon_owl', 'prism_dragon']];

    Livewire::actingAs($player)->test(BloomGame::class)
        ->call('saveProgress', json_encode($state, JSON_THROW_ON_ERROR))
        ->assertHasErrors('gameState.fantasy.party');

    expect(BloomGardenSave::query()->where('user_id', $player->id)->exists())->toBeFalse();
    expect(BloomFantasySave::query()->where('user_id', $player->id)->exists())->toBeFalse();
});

it('builds the global leaderboard from database saves instead of demo rivals', function () {
    BloomGardenSave::query()->delete();

    $topPlayer = User::factory()->create(['name' => 'Pemain Atas']);
    $currentPlayer = User::factory()->create(['name' => 'Pemain Saya']);

    foreach ([[$topPlayer, 800], [$currentPlayer, 450]] as [$player, $score]) {
        $gameState = bloomPayload($score, $score, $score);
        Livewire::actingAs($player)
            ->test(BloomGame::class)
            ->call('saveProgress', $gameState)
            ->assertHasNoErrors();
    }

    $this->actingAs($currentPlayer);
    expect(BloomGardenSave::query()->count())->toBe(2);
    $players = (new BloomGame)->getLeaderboard('global');

    expect($players)->toHaveCount(2)
        ->and($players[0]['nickname'])->toBe('Pemain Atas')
        ->and($players[0]['avatarUrl'])->toBeNull()
        ->and($players[0]['coins'])->toBe(800)
        ->and($players[1]['isMe'])->toBeTrue();
});

it('rejects invalid progress and requires authentication', function () {
    $player = User::factory()->create();
    Livewire::actingAs($player)
        ->test(BloomGame::class)
        ->call('saveProgress', '{"coins":"many"}')
        ->assertHasErrors('gameState.coins');

    auth()->logout();
    $this->get(route('bloom'))->assertRedirect(route('login'));
});
