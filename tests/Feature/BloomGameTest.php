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
        ->assertSee('app/games/bloom/bloom-battle.js', false)
        ->assertSee('bloom-game.css?v=29', false)
        ->assertSee('bloom-battle.js?v=4', false)
        ->assertSee('bloom-game.js?v=34', false)
        ->assertSee('data-bloom-sound-url="'.asset('app/games/bloom/sounds').'"', false)
        ->assertSee('app/games/bloom/bloom-game.js', false)
        ->assertDontSee('<iframe', false);

    $this->get(route('bloom', ['game_launch' => '1', 'game_icon' => 'bloom']))
        ->assertOk()
        ->assertSee('class="game-launch-icon-tile grid place-items-center"', false);
});

it('offers a localized five-essence RPG pack for 250 coins and persists its reward in Bloom state', function () {
    $view = file_get_contents(resource_path('views/livewire/bloom-game.blade.php'));
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));

    expect($view)->toContain("__('ui.bloom_static.essence_shop')")
        ->and($script)->toContain('const ESSENCE_PACK_AMOUNT = 5;')
        ->toContain('const ESSENCE_PACK_PRICE = 5000;')
        ->toContain('state.coins -= ESSENCE_PACK_PRICE;')
        ->toContain('state.fantasy.essence += ESSENCE_PACK_AMOUNT;')
        ->toContain('saveState();')
        ->toContain('renderShop();')
        ->toContain('bloomT("static_essence_pack")')
        ->toContain('bloomT("msg_essence_limit")');

    foreach (['id', 'en', 'ja'] as $locale) {
        $translations = require lang_path($locale.'/ui.php');
        expect($translations['bloom_static']['essence_shop'])->not->toBeEmpty()
            ->and($translations['bloom_static']['essence_pack'])->not->toBeEmpty()
            ->and($translations['bloom_messages']['essence_limit'])->not->toBeEmpty();
    }
});

it('supports spirit training through level 100 and keeps it aligned with save validation', function () {
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));
    $component = file_get_contents(app_path('Livewire/BloomGame.php'));

    expect($script)
        ->toContain('familiar.level >= 100')
        ->toContain('stats.level >= 100 || state.fantasy.essence < cost')
        ->toContain('Math.min(100, Math.floor(Number(savedLevels[id])))')
        ->toContain('Math.min(20, Math.floor(Number(savedSkillLevels[id])))')
        ->and($component)
        ->toContain("'gameState.fantasy.levels.*' => ['integer', 'between:1,100']")
        ->toContain("'gameState.fantasy.skillLevels.*' => ['integer', 'between:1,20']")
        ->toContain("'gameState.fantasy.battle.attack' => ['required_with:gameState.fantasy.battle', 'integer', 'min:0', 'max:5000']")
        ->toContain("'gameState.fantasy.battle.roster.*.level' => ['sometimes', 'integer', 'between:1,100']")
        ->toContain("'gameState.fantasy.battle.roster.*.skillLevel' => ['sometimes', 'integer', 'between:1,20']")
        ->toContain("'gameState.fantasy.battle.roster.*.skillPower' => ['sometimes', 'integer', 'between:1,1000']");

    $player = User::factory()->create();
    $state = json_decode(bloomPayload(0, 0, 0), true, flags: JSON_THROW_ON_ERROR);
    $state['fantasy'] = [
        'creatures' => ['prism_dragon' => 21, 'moon_owl' => 1, 'cinder_cat' => 1],
        'levels' => ['prism_dragon' => 100, 'moon_owl' => 100, 'cinder_cat' => 100],
        'skillLevels' => ['prism_dragon' => 20, 'moon_owl' => 20, 'cinder_cat' => 20],
        'attributes' => [
            'prism_dragon' => ['attack' => 99],
            'moon_owl' => ['attack' => 99],
            'cinder_cat' => ['attack' => 99],
        ],
        'party' => ['prism_dragon', 'moon_owl', 'cinder_cat'],
        'battle' => [
            'boss' => 'prism_titan',
            'bossLevel' => 100,
            'bossAttack' => 174,
            'hp' => 1994,
            'maxHp' => 1994,
            'bossHp' => 580,
            'maxBossHp' => 580,
            'attack' => 1254,
            'defense' => 114,
            'roster' => [
                ['id' => 'prism_dragon', 'level' => 100, 'style' => 'breath', 'attack' => 422, 'defense' => 42, 'hp' => 690, 'maxHp' => 690, 'mp' => 42, 'maxMp' => 60, 'skillLevel' => 20, 'skillId' => 'prism_breath', 'skillKind' => 'damage', 'skillStyle' => 'breath', 'skillPower' => 505, 'skillCost' => 42, 'skillCooldown' => 0, 'skillCooldownMax' => 2],
                ['id' => 'moon_owl', 'level' => 100, 'style' => 'magic', 'attack' => 417, 'defense' => 39, 'hp' => 662, 'maxHp' => 662, 'mp' => 34, 'maxMp' => 60, 'skillLevel' => 20, 'skillId' => 'lunar_bolt', 'skillKind' => 'damage', 'skillStyle' => 'magic', 'skillPower' => 475, 'skillCost' => 34, 'skillCooldown' => 0, 'skillCooldownMax' => 2],
                ['id' => 'cinder_cat', 'level' => 100, 'style' => 'melee', 'attack' => 415, 'defense' => 33, 'hp' => 642, 'maxHp' => 642, 'mp' => 28, 'maxMp' => 60, 'skillLevel' => 20, 'skillId' => 'ember_claw', 'skillKind' => 'damage', 'skillStyle' => 'melee', 'skillPower' => 470, 'skillCost' => 28, 'skillCooldown' => 0, 'skillCooldownMax' => 1],
            ],
            'partyCount' => 3,
            'phase' => 'player',
            'nextPartyIndex' => 0,
            'bossTargetIndex' => 0,
            'round' => 1,
            'actionSequence' => 0,
            'pendingAction' => null,
            'status' => 'active',
            'rewardGranted' => false,
        ],
    ];

    Livewire::actingAs($player)->test(BloomGame::class)
        ->call('saveProgress', json_encode($state, JSON_THROW_ON_ERROR))
        ->assertHasNoErrors();

    $savedFantasy = BloomFantasySave::query()->where('user_id', $player->id)->firstOrFail()->fantasy_state;
    expect($savedFantasy['levels']['prism_dragon'])->toBe(100)
        ->and($savedFantasy['skillLevels']['prism_dragon'])->toBe(20)
        ->and($savedFantasy['battle']['roster'][0]['level'])->toBe(100)
        ->and($savedFantasy['battle']['roster'][0]['skillPower'])->toBe(505);

    $state['fantasy']['levels']['sprout_fox'] = 101;
    Livewire::actingAs($player)->test(BloomGame::class)
        ->call('saveProgress', json_encode($state, JSON_THROW_ON_ERROR))
        ->assertHasErrors('gameState.fantasy.levels.sprout_fox');

    $state['fantasy']['levels']['sprout_fox'] = 100;
    $state['fantasy']['battle']['roster'][0]['level'] = 101;
    Livewire::actingAs($player)->test(BloomGame::class)
        ->call('saveProgress', json_encode($state, JSON_THROW_ON_ERROR))
        ->assertHasErrors('gameState.fantasy.battle.roster.0.level');

    $state['fantasy']['battle']['roster'][0]['level'] = 100;
    $state['fantasy']['battle']['roster'][0]['skillLevel'] = 21;
    Livewire::actingAs($player)->test(BloomGame::class)
        ->call('saveProgress', json_encode($state, JSON_THROW_ON_ERROR))
        ->assertHasErrors('gameState.fantasy.battle.roster.0.skillLevel');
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
        ->toContain('free: ["📦", "static_pass_free_crate"]')
        ->toContain('paid: ["🎁", "static_pass_paid_crate"]')
        ->toContain('xp: ["🪅", "static_pass_xp_crate"]')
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
        ->toContain('icon: "🧺"')
        ->toContain('icon: "🌱"')
        ->toContain('icon: "💰"')
        ->toContain('icon: "📦"')
        ->toContain('icon: "🛠️"')
        ->toContain('icon: "🎡"')
        ->toContain('icon: "🎫"')
        ->toContain('function normalizeStoredQuestPresentation()')
        ->toContain('icon: template.icon,')
        ->toContain('desc: template.mk(target),')
        ->toContain('normalizeStoredQuestPresentation();')
        ->toContain('const icon = template?.icon || q.icon || "🌱";');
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
        ->toContain('if (locale === "id")')
        ->toContain('`${hours}j ${minutes}m`')
        ->toContain('return `${s} dtk`;')
        ->toContain('if (locale === "ja")')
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
        ->toContain('{ plots: 20, cols: 5, rows: 4, label: "5×4", price: 2000 }');
});

it('lays out the 12-plot Bloom field in three columns and four rows', function () {
    expect(file_get_contents(public_path('app/games/bloom/bloom-game.js')))
        ->toContain('{ plots: 12, cols: 3, rows: 4, label: "3×4", price: 250 }');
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
        ->toContain('main.clientHeight - verticalPadding - fixedContentHeight')
        ->toContain('window.addEventListener("resize", fitGardenToViewport');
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
        ->toContain('`finwise_bloom_${userId}_v6`')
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

it('persists an in-progress turn action to both Bloom snapshots without losing its sequence', function () {
    $player = User::factory()->create();
    $state = json_decode(bloomPayload(0, 0, 0), true, flags: JSON_THROW_ON_ERROR);
    $state['fantasy'] = [
        'hunts' => 0, 'lastHuntAt' => 0,
        'creatures' => ['sprout_fox' => 1, 'moon_owl' => 1],
        'levels' => [], 'party' => ['sprout_fox', 'moon_owl'],
        'wins' => 0, 'essence' => 0, 'buff' => null,
        'battle' => [
            'boss' => 'bramble_guardian', 'hp' => 118, 'maxHp' => 124,
            'bossHp' => 69, 'maxBossHp' => 82, 'attack' => 34, 'defense' => 11,
            'attackBonus' => 0,
            'roster' => [
                ['id' => 'sprout_fox', 'style' => 'melee', 'attack' => 13, 'defense' => 5, 'hp' => 50, 'maxHp' => 56],
                ['id' => 'moon_owl', 'style' => 'magic', 'attack' => 21, 'defense' => 6, 'hp' => 68, 'maxHp' => 68],
            ],
            'partyCount' => 2, 'phase' => 'player', 'nextPartyIndex' => 1,
            'bossTargetIndex' => 0, 'round' => 1, 'actionSequence' => 1,
            'pendingAction' => ['id' => 1, 'type' => 'player-attack', 'actorIndex' => 0, 'target' => 'boss', 'damage' => 17, 'style' => 'melee', 'critical' => false, 'outcome' => null],
            'status' => 'active', 'rewardGranted' => false,
        ],
    ];

    Livewire::actingAs($player)->test(BloomGame::class)
        ->call('saveProgress', json_encode($state, JSON_THROW_ON_ERROR))
        ->assertHasNoErrors();

    expect(BloomGardenSave::query()->where('user_id', $player->id)->firstOrFail()->game_state['fantasy']['battle'])
        ->toEqual($state['fantasy']['battle'])
        ->and(BloomFantasySave::query()->where('user_id', $player->id)->firstOrFail()->fantasy_state['battle'])
        ->toEqual($state['fantasy']['battle']);

    $state['fantasy']['battle']['hp'] = 0;
    $state['fantasy']['battle']['roster'][0]['hp'] = 0;
    $state['fantasy']['battle']['roster'][1]['hp'] = 0;
    $state['fantasy']['battle']['pendingAction'] = ['id' => 2, 'type' => 'defeat', 'damage' => 0, 'target' => null, 'outcome' => 'defeat'];
    $state['fantasy']['battle']['status'] = 'defeat';

    Livewire::actingAs($player)->test(BloomGame::class)
        ->call('saveProgress', json_encode($state, JSON_THROW_ON_ERROR))
        ->assertHasNoErrors();
});

it('persists enemy turns, levels, and the enemy formation in both Bloom snapshots', function () {
    $player = User::factory()->create();
    $state = json_decode(bloomPayload(0, 0, 0), true, flags: JSON_THROW_ON_ERROR);
    $state['fantasy'] = [
        'hunts' => 0, 'lastHuntAt' => 0,
        'creatures' => ['sprout_fox' => 2], 'levels' => ['sprout_fox' => 3],
        'skillLevels' => ['sprout_fox' => 2], 'attributes' => ['sprout_fox' => ['hp' => 1]],
        'party' => ['sprout_fox'], 'wins' => 0, 'essence' => 0, 'buff' => null,
        'battle' => [
            'boss' => 'bramble_guardian', 'bossLevel' => 3, 'bossAttack' => 24,
            'bossMp' => 28, 'maxBossMp' => 60, 'bossSkillId' => 'thorn_slam', 'bossSkillKind' => 'damage',
            'bossSkillStyle' => 'boss', 'bossSkillPower' => 175, 'bossSkillCost' => 34, 'bossSkillCooldown' => 0, 'bossSkillCooldownMax' => 1,
            'hp' => 56, 'maxHp' => 56, 'bossHp' => 190, 'maxBossHp' => 190,
            'attack' => 17, 'defense' => 7, 'attackBonus' => 0,
            'roster' => [['id' => 'sprout_fox', 'level' => 3, 'style' => 'melee', 'attack' => 17, 'defense' => 7, 'hp' => 56, 'maxHp' => 56, 'mp' => 28, 'maxMp' => 60, 'skillLevel' => 2, 'skillId' => 'fox_pounce', 'skillKind' => 'damage', 'skillStyle' => 'melee', 'skillPower' => 185, 'skillCost' => 24, 'skillCooldown' => 0, 'skillCooldownMax' => 1]],
            'enemies' => [['id' => 'enemy_wolf', 'sprite' => 'asset_wolf', 'style' => 'melee', 'level' => 1, 'hp' => 58, 'maxHp' => 58, 'attack' => 13, 'defense' => 4, 'mp' => 30, 'maxMp' => 60, 'skillLevel' => 1, 'skillId' => 'enemy_wolf_howl', 'skillKind' => 'damage', 'skillStyle' => 'melee', 'skillPower' => 160, 'skillCost' => 26, 'skillCooldown' => 0, 'skillCooldownMax' => 1]],
            'partyCount' => 1, 'phase' => 'enemy', 'nextPartyIndex' => 1, 'nextEnemyIndex' => 1,
            'bossTargetIndex' => 0, 'round' => 1, 'actionSequence' => 1,
            'pendingAction' => ['id' => 1, 'type' => 'enemy-skill', 'actorEnemyIndex' => 0, 'target' => 'spirit', 'targetIndex' => 0, 'skillId' => 'enemy_wolf_howl', 'damage' => 8, 'style' => 'melee', 'critical' => false, 'outcome' => null],
            'status' => 'active', 'rewardGranted' => false,
        ],
    ];

    Livewire::actingAs($player)->test(BloomGame::class)
        ->call('saveProgress', json_encode($state, JSON_THROW_ON_ERROR))
        ->assertHasNoErrors();

    $persistedBattle = $state['fantasy']['battle'];
    unset($persistedBattle['enemies'][0]['sprite'], $persistedBattle['enemies'][0]['style']);

    expect(BloomGardenSave::query()->where('user_id', $player->id)->firstOrFail()->game_state['fantasy']['battle'])
        ->toEqual($persistedBattle)
        ->and(BloomFantasySave::query()->where('user_id', $player->id)->firstOrFail()->fantasy_state['battle'])
        ->toEqual($persistedBattle)
        ->and(BloomGardenSave::query()->where('user_id', $player->id)->firstOrFail()->game_state['fantasy']['skillLevels'])
        ->toBe(['sprout_fox' => 2])
        ->and(BloomFantasySave::query()->where('user_id', $player->id)->firstOrFail()->fantasy_state['attributes'])
        ->toBe(['sprout_fox' => ['hp' => 1]]);

    $state['fantasy']['battle']['enemies'][] = [
        'id' => 'enemy_treant', 'level' => 1, 'hp' => 70, 'maxHp' => 70, 'attack' => 10, 'defense' => 5,
    ];
    $state['fantasy']['battle']['enemies'][] = [
        'id' => 'enemy_deer', 'level' => 1, 'hp' => 58, 'maxHp' => 58, 'attack' => 9, 'defense' => 5,
    ];
    expect($state['fantasy']['battle']['enemies'])->toHaveCount(3);

    Livewire::actingAs($player)->test(BloomGame::class)
        ->call('saveProgress', json_encode($state, JSON_THROW_ON_ERROR))
        ->assertHasErrors('gameState.fantasy.battle.enemies');
});

it('keeps all animated battle controls and result labels translated', function () {
    $battleKeys = ['battle_flee', 'battle_speed', 'battle_sound_label', 'battle_sound_on', 'battle_sound_off', 'battle_close', 'battle_turn', 'battle_round', 'battle_skill_turn', 'battle_mp', 'battle_heal', 'battle_victory', 'battle_defeat', 'battle_hit', 'skill_label', 'skill_upgrade', 'skill_max', 'skill_info', 'skill_cost', 'skill_cooldown', 'skill_ready', 'skill_cooldown_rounds', 'skill_power', 'skill_power_bonus', 'attribute_points', 'attribute_hp', 'attribute_attack', 'attribute_defense', 'codex_open', 'codex_title', 'codex_spirits', 'codex_minions', 'codex_bosses', 'codex_attack_type', 'codex_type_label', 'codex_max_level', 'codex_attribute_points', 'codex_skill', 'codex_hp', 'codex_attack', 'codex_defense', 'codex_mp', 'codex_not_applicable', 'codex_type_melee', 'codex_type_support', 'codex_type_ranged', 'codex_type_magic', 'codex_type_breath', 'codex_type_boss', 'enemy_fox', 'enemy_deer', 'enemy_cat', 'enemy_hare', 'enemy_owl', 'enemy_drake', 'enemy_wolf', 'enemy_treant', 'enemy_golem'];
    $skillIds = ['fox_pounce', 'forest_mend', 'ember_claw', 'gale_arrow', 'lunar_bolt', 'prism_breath', 'enemy_fox_pounce', 'enemy_deer_mend', 'enemy_cat_flare', 'enemy_hare_gale', 'enemy_owl_moonbolt', 'enemy_drake_breath', 'enemy_wolf_howl', 'enemy_treant_rootslam', 'enemy_golem_crush', 'thorn_slam', 'inferno_breath', 'prism_crush'];

    foreach (['id', 'en', 'ja'] as $locale) {
        $messages = require lang_path($locale.'/ui.php');

        foreach ([...$battleKeys, ...array_map(fn ($id) => 'skill_'.$id, $skillIds), ...array_map(fn ($id) => 'skill_desc_'.$id, $skillIds)] as $key) {
            expect($messages['bloom_messages'][$key] ?? null)->not->toBeEmpty();
        }
    }
});

it('renders unique public sprites for every battle spirit and boss', function () {
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));
    $battleScript = file_get_contents(public_path('app/games/bloom/bloom-battle.js'));
    $styles = file_get_contents(public_path('app/games/bloom/bloom-game.css'));

    expect($script)
        ->toContain('class="boss-art"')
        ->toContain('class="sprite-art"')
        ->toContain('spirit-card-portrait spirit-${id}')
        ->toContain('class="arena-enemies"')
        ->toContain('function battleEnemySprite(enemy, index, count)')
        ->toContain('const formation = count === 1 || index === 0 ? "upper" : "lower";')
        ->toContain('Array.from({ length: 2 }')
        ->toContain('Lv. ${battle.bossLevel}')
        ->toContain('Lv. ${member.level || 1}')
        ->toContain('Lv. ${enemy.level}')
        ->toContain('data-spirit-hp-label="${index}">${member.hp}/${member.maxHp}')
        ->toContain('data-enemy-hp-label="${index}">${enemy.hp}/${enemy.maxHp}')
        ->toContain('id="battle-boss-hp-label">${battle.bossHp}/${battle.maxBossHp}')
        ->toContain('bloomT(`msg_${enemy.id}`)')
        ->toContain('`msg_${state.fantasy.battle.enemies[action.actorEnemyIndex].id}`')
        ->toContain('function availableSpiritAttributePoints(id)')
        ->toContain('function allocateSpiritAttribute(id, attribute)')
        ->toContain('function upgradeSpiritSkill(id)')
        ->toContain('function spiritSkillIcon(style)')
        ->toContain('function toggleSpiritSkillInfo(id)')
        ->toContain('function showSpiritSkillInfo(id)')
        ->toContain('class="spirit-skill-tooltip" role="tooltip"')
        ->toContain('popover="manual"')
        ->toContain('familiar.hp - familiar.attributeBonuses.hp')
        ->toContain('class="spirit-attribute-bonus">(+${familiar.attributeBonuses.hp})')
        ->toContain('function skillPowerSummary(skillId, currentPower)')
        ->toContain('...BloomBattle.spiritProgression(')
        ->toContain('bloomT("msg_skill_power_bonus", { power: basePower, bonus })')
        ->toContain('function renderFantasyCodex()')
        ->toContain('function selectFantasyCodexCategory(category)')
        ->toContain('function fantasyCodexPortrait(kind, id, sprite)')
        ->toContain('const maxSpiritLevel = 100')
        ->toContain('const maxSkillLevel = 20')
        ->toContain('const maxEnemyLevel = Math.max(')
        ->toContain('boss.level + Math.floor(winsAtMaxLevel / 3)')
        ->toContain('FAMILIAR_IDS.map((id) =>')
        ->toContain('SPIRIT_ENEMIES.map((enemy) =>')
        ->toContain('SPIRIT_BOSSES.map((boss) =>')
        ->toContain('role="tab" data-codex-tab="${category.id}"')
        ->toContain('<details class="fantasy-codex-entry">')
        ->toContain('msg_codex_max_level')
        ->toContain('ontoggle="setFantasyCodexOpen(this.open)"')
        ->toContain('msg_codex_attack_type')
        ->toContain('msg_codex_type_label')
        ->toContain('root?.querySelector(".spirit-collection")?.scrollTop || 0')
        ->toContain('const partyOrderA = fantasy.party.indexOf(a)')
        ->toContain('familiarStats(b).level - familiarStats(a).level')
        ->toContain('function battleSkillStatus(side, index, unit)')
        ->toContain('function showBattleSkillInfo(side, key)')
        ->toContain('function toggleBattleSkillInfo(side, key)')
        ->toContain('class="arena-skill-tooltip"')
        ->toContain('popover="manual"')
        ->toContain('class="arena-skill-status skill-status-${unit.skillStyle || "magic"} ${cooldown ? "is-cooling" : "is-ready"}"')
        ->toContain('id="battle-round-line"')
        ->toContain('msg_skill_cooldown_rounds')
        ->toContain('async function playBattleCharge(actor, style, isBossAction)')
        ->toContain('async function playBattleProjectile(style, isSkill, isEnemyAction)')
        ->toContain('async function playBattleSlash(target, isSkill)')
        ->toContain('async function playBattleImpact(target, style, isSkill, isHeal)')
        ->toContain('battle.pendingAction?.type?.startsWith("boss-") ? 1 : 0')
        ->toContain('syncBattleSkillStatus("spirit", index, member)')
        ->toContain('syncBattleSkillStatus("enemy", index, enemy)')
        ->toContain('const duplicateCost = skillLevel')
        ->toContain('const skillCost = familiar.skillLevel')
        ->toContain('mp: 30,')
        ->toContain('maxMp: 60,')
        ->toContain('skillCooldown: 0,')
        ->toContain('onclick="fleeSpiritBattle()"')
        ->not->toContain('battle-auto')
        ->not->toContain('battle-pause')
        ->toContain('SPIRIT_ENEMIES')
        ->toContain('data-boss="${boss.id}"')
        ->toContain('delay = 1000 + Math.random() * 2200')
        ->toContain('Math.max(1000, delay)')
        ->toContain('Math.floor(Math.random() * candidates.length)')
        ->toContain('is-idle-trot');

    expect($battleScript)
        ->toContain('enemies.slice(0, 2)')
        ->toContain('function skillFor(unit)')
        ->toContain('function restoreMp(battle)')
        ->toContain("skill ? 'player-skill' : 'player-attack'");

    foreach (['fox-idle.png', 'deer-idle.png', 'rabbit-idle.png', 'tiny-creatures.png'] as $asset) {
        expect(file_exists(public_path('app/games/bloom/sprites/'.$asset)))->toBeTrue();
        expect($styles)->toContain($asset);
    }

    foreach ([
        'sprout_fox' => 'fox-idle.png',
        'dew_deer' => 'deer-idle.png',
        'cinder_cat' => 'tiny-creatures.png',
        'storm_hare' => 'rabbit-idle.png',
        'moon_owl' => 'tiny-creatures.png',
        'prism_dragon' => 'tiny-creatures.png',
    ] as $spirit => $asset) {
        expect($styles)->toContain('.spirit-'.$spirit.' .sprite-art');
        expect($styles)->toContain($asset);
    }

    foreach (['bramble_guardian', 'ember_wyrm', 'prism_titan'] as $boss) {
        expect($styles)->toContain('.battle-boss-sprite[data-boss="'.$boss.'"] .boss-art');
    }

    expect($styles)
        ->toContain('.arena-spirit-slot[data-formation="upper"]')
        ->toContain('.arena-spirit-slot[data-formation="lower"]')
        ->toContain('.arena-spirit-slot[data-formation="front"]')
        ->toContain('.arena-boss { position:absolute; top:16%; left:57%; right:auto; z-index:1; width:35%; height:70%; justify-content:center; }')
        ->toContain('.arena-enemy-slot[data-enemy-formation="upper"] { top:1%; right:4%; }')
        ->toContain('.arena-enemy-slot[data-enemy-formation="lower"] { bottom:0; right:4%; }')
        ->toContain('.arena-enemy-slot .arena-nameplate strong { display:block; width:100%; white-space:normal; overflow-wrap:anywhere; text-align:center; }')
        ->toContain('.arena-spirit-slot>.arena-nameplate,.arena-enemy-slot>.arena-nameplate,.arena-boss>.arena-nameplate { width:clamp(74px,22vw,96px); min-height:2.2em; }')
        ->toContain('.arena-spirit-slot>.arena-health,.arena-enemy-slot>.arena-health,.arena-boss>.arena-health { width:clamp(74px,22vw,96px); height:16px; margin:3px auto 5px; }')
        ->toContain('.arena-boss .arena-health { height:16px; margin:3px auto 5px; }')
        ->toContain('.arena-boss .battle-boss-sprite { width:clamp(84px,25vw,120px); height:58%; }')
        ->toContain('.arena-mana { position:relative; width:clamp(74px,22vw,96px); height:12px;')
        ->toContain('.fantasy-codex { margin-top:12px;')
        ->toContain('.fantasy-codex-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr));')
        ->toContain('.fantasy-codex-entry>summary { display:grid; grid-template-columns:44px minmax(0,1fr) 14px;')
        ->toContain('.fantasy-codex-boss.battle-boss-sprite[data-boss] .boss-art { transform:translateX(-50%) scaleX(-1) scale(.38); }')
        ->toContain('.fantasy-codex-stats { display:grid; grid-column:2/-1; grid-template-columns:repeat(2,minmax(0,1fr));')
        ->toContain('.fantasy-codex-skill { display:grid; gap:3px;')
        ->toContain('.arena-round-line { position:relative; z-index:5;')
        ->toContain('.arena-skill-status { position:relative; z-index:2; display:flex;')
        ->toContain('.arena-skill-progress i { display:block; width:100%;')
        ->toContain('.arena-stage.is-skill-shaking { animation:arena-skill-shake .42s ease-out; }')
        ->toContain('@keyframes skill-cast-pulse')
        ->toContain('.spirit-card-progression,.spirit-attribute-allocation { display:flex; flex:1 0 100%;')
        ->toContain('.battle-damage.is-heal { color:#86efac;')
        ->toContain('.boss-art { display:block; width:102px; height:102px; background-image:url(\'./sprites/tiny-creatures.png\'); background-size:1020px 1836px; background-repeat:no-repeat; image-rendering:pixelated; transform:scaleX(-1) scale(.66); }')
        ->toContain('.spirit-grove-popup:has(.fantasy-arena) { width:min(96vw,430px); max-width:430px; max-height:min(88vh,calc(100dvh - 24px)); padding:12px; overflow-x:hidden; overflow-y:auto; overscroll-behavior:contain; }')
        ->toContain('.battle-spirit.is-acting .sprite-art { animation:none; }')
        ->toContain('.battle-spirit.spirit-dew_deer:not(.is-acting) .sprite-art { animation:deer-graze 10s steps(1,end) infinite; }')
        ->toContain('animation:spirit-idle 4.2s ease-in-out infinite;')
        ->toContain('.battle-spirit.is-idle-trot { animation:spirit-idle-trot .56s ease-in-out both; }')
        ->toContain('transform:translate(8px,-3px) rotateX(5deg) scale(1.035);')
        ->toContain('background-position:-432px 0;')
        ->toContain('.spirit-sprout_fox .sprite-art { width:96px; height:54px; background-image:url(\'./sprites/fox-idle.png\'); background-size:576px 54px; }')
        ->toContain('.spirit-dew_deer .sprite-art { width:108px; height:78px; background-image:url(\'./sprites/deer-idle.png\'); background-size:1080px 78px; }')
        ->toContain('background-position:-306px -1122px;')
        ->toContain('background-position:-306px -306px;')
        ->toContain('background-position:-816px -1224px;')
        ->toContain('.arena-controls .battle-sound-toggle')
        ->toContain('.battle-sparks')
        ->toContain('.battle-shockwave')
        ->toContain('.arena-stage.is-defeat')
        ->toContain('.battle-sparks,.battle-shockwave { display:none; }');
});

it('provides CC0 battle sound effects, arena sound toggle, and impact VFX hooks', function () {
    $script = file_get_contents(public_path('app/games/bloom/bloom-game.js'));
    $styles = file_get_contents(public_path('app/games/bloom/bloom-game.css'));
    $soundsDir = public_path('app/games/bloom/sounds');

    $soundFiles = [
        'battle-start.mp3',
        'skill-charge.mp3',
        'attack-melee.mp3',
        'attack-ranged.mp3',
        'attack-magic.mp3',
        'attack-breath.mp3',
        'skill-heal.mp3',
        'hit-impact.mp3',
        'unit-defeat.mp3',
        'battle-victory.mp3',
        'battle-defeat.mp3',
    ];

    expect(file_exists($soundsDir.'/ASSET-CREDITS.txt'))->toBeTrue();

    foreach ($soundFiles as $file) {
        expect(file_exists($soundsDir.'/'.$file))->toBeTrue()
            ->and($script)->toContain($file);
    }

    expect($script)
        ->toContain('const BATTLE_SOUND_STORAGE_KEY = "finwise_bloom_battle_sound_muted";')
        ->toContain('function loadBattleSoundConfig(root)')
        ->toContain('function toggleBattleSound()')
        ->toContain('function stopBattleSounds()')
        ->toContain('function playBattleSound(type, options = {})')
        ->toContain('function playBattleSynthFallback(type)')
        ->toContain('class="battle-sound-toggle')
        ->toContain('onclick="toggleBattleSound()"')
        ->toContain('function spawnBattleSparks(target, style, isSkill, isHeal)')
        ->toContain('battle-shockwave shockwave-')
        ->toContain('battle.status === "defeat" ? "is-defeat" : ""');

    expect($styles)
        ->toContain('.arena-controls .battle-sound-toggle.is-muted')
        ->toContain('@keyframes battle-spark-fly');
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
