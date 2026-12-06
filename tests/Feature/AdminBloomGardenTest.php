<?php

use App\Livewire\Admin\BloomGarden as AdminBloomGarden;
use App\Models\BloomGameSetting;
use App\Models\BloomGardenSave;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('restricts Bloom management to user id one', function () {
    $user = User::factory()->create(['id' => 2]);

    $this->actingAs($user)->get(route('admin.bloom'))->assertForbidden();
});

it('shows the Bloom management shortcut only to the admin', function () {
    $admin = User::factory()->create(['id' => 1]);
    $player = User::factory()->create(['id' => 2]);

    $this->actingAs($admin)->get(route('more'))->assertOk()->assertSee(route('admin.bloom'));
    $this->actingAs($player)->get(route('more'))->assertOk()->assertDontSee(route('admin.bloom'));
});

it('provides all Bloom management labels in each supported locale', function () {
    $keys = [
        'admin_bloom_title', 'admin_bloom_subtitle', 'admin_bloom_players', 'admin_bloom_search',
        'admin_bloom_empty', 'admin_bloom_select_player', 'admin_bloom_user_id', 'admin_bloom_total_earned',
        'admin_bloom_season_earned', 'admin_bloom_updated', 'admin_bloom_pass_xp', 'admin_bloom_wheel_spins',
        'admin_bloom_fields', 'admin_bloom_field_number', 'admin_bloom_level', 'admin_bloom_unlocked',
        'admin_bloom_locked', 'admin_bloom_no_fields', 'admin_bloom_inventory', 'admin_bloom_inventory_empty',
        'admin_bloom_resources', 'admin_bloom_coins', 'admin_bloom_fragments', 'admin_bloom_keys',
        'admin_bloom_fragments_hint', 'admin_bloom_xp_crates', 'admin_bloom_xp_crate_limit',
        'admin_bloom_save', 'admin_bloom_saved',
        'admin_bloom_game_settings', 'admin_bloom_tab_settings', 'admin_bloom_tab_players', 'admin_bloom_settings_help', 'admin_bloom_settings_save', 'admin_bloom_settings_invalid',
        'admin_bloom_settings_saved',
        'admin_bloom_catalog', 'admin_bloom_crates', 'admin_bloom_crate_free', 'admin_bloom_crate_paid',
        'admin_bloom_crate_xp', 'admin_bloom_price', 'admin_bloom_cooldown_minutes', 'admin_bloom_grow_seconds',
        'admin_bloom_sell_price', 'admin_bloom_seed_price', 'admin_bloom_rarity', 'admin_bloom_pass',
        'admin_bloom_pass_max_level', 'admin_bloom_xp_per_level', 'admin_bloom_pass_price',
        'admin_bloom_free_rewards', 'admin_bloom_paid_rewards', 'admin_bloom_pass_level', 'admin_bloom_reward',
        'admin_bloom_amount', 'admin_bloom_quantity', 'admin_bloom_reward_kind', 'admin_bloom_reward_plant',
        'admin_bloom_quests', 'admin_bloom_minimum', 'admin_bloom_maximum', 'admin_bloom_shop_fields',
        'admin_bloom_second_field_price', 'admin_bloom_auto_seller_price', 'admin_bloom_shop_refresh_minutes',
        'admin_bloom_field_stage_price', 'admin_bloom_weather_wheel_season', 'admin_bloom_mutation_percent',
        'admin_bloom_key_drop_percent', 'admin_bloom_weather_minutes', 'admin_bloom_prismatic_key_cost',
        'admin_bloom_season_days', 'admin_bloom_participation_coins', 'admin_bloom_quest_refresh_minutes',
        'admin_bloom_daily_rerolls', 'admin_bloom_wheel_max_spins', 'admin_bloom_wheel_regen_minutes',
        'admin_bloom_wheel_refresh_hours', 'admin_bloom_wheel_paid_price', 'admin_bloom_season_rewards',
        'admin_bloom_season_rank_reward', 'admin_bloom_tool_wateringcan', 'admin_bloom_tool_shovel',
        'admin_bloom_wheel_slots', 'admin_bloom_wheel_slot', 'admin_bloom_chance_percent',
        'admin_bloom_quest_bonus', 'admin_bloom_plots', 'admin_bloom_columns', 'admin_bloom_rows',
        ...array_map(fn ($type) => 'admin_bloom_reward_type_'.$type, ['coins', 'crate', 'tool', 'seed', 'keys', 'epic_random', 'final_free', 'final_paid']),
        ...array_map(fn ($kind) => 'admin_bloom_reward_kind_'.$kind, ['free', 'paid', 'xp', 'water', 'shovel']),
        ...array_map(fn ($quest) => 'admin_bloom_quest_'.$quest, ['harvest', 'plant', 'sellcoins', 'crate', 'tool', 'spin', 'fragments']),
    ];

    foreach (['id', 'en', 'ja'] as $locale) {
        app()->setLocale($locale);
        $translations = require lang_path($locale.'/ui.php');
        expect(array_diff($keys, array_keys($translations)))->toBeEmpty();
    }
});

it('shows readable Bloom progress and resource controls to the admin', function () {
    $admin = User::factory()->create(['id' => 1]);
    $player = User::factory()->create(['name' => 'Pemain Kebun']);
    $save = BloomGardenSave::query()->create([
        'user_id' => $player->id,
        'game_state' => [
            'coins' => 240,
            'fragments' => 12,
            'keys' => 2,
            'xpCrates' => 1,
            'fields' => [
                ['plots' => [['plant' => 'carrot'], null, null], 'level' => 1, 'unlocked' => true],
                ['plots' => [null, null], 'level' => 0, 'unlocked' => false],
            ],
            'inventory' => ['seed_carrot' => 4, 'tool_water' => 2],
            'pass' => ['xp' => 35],
            'wheel' => ['spins' => 2],
        ],
        'profile' => ['name' => $player->name, 'photoUrl' => null],
        'nickname' => $player->name,
        'total_coins_earned' => 800,
        'season_coins_earned' => 180,
        'season_started_at' => 1_800_000_000_000,
    ]);

    $this->actingAs($admin)->get(route('admin.bloom'))
        ->assertOk()
        ->assertSee(__('ui.admin_bloom_title'))
        ->assertSee(__('ui.admin_bloom_tab_settings'))
        ->assertSee(__('ui.admin_bloom_tab_players'))
        ->assertDontSee('id="admin-bloom-settings-panel"', false)
        ->assertDontSee('id="admin-bloom-players-panel"', false)
        ->assertDontSee('Pemain Kebun')
        ->assertDontSee('id="admin-bloom-plant-carrot-growTime"', false);

    Livewire::actingAs($admin)->test(AdminBloomGarden::class)
        ->call('selectSave', $save->id)
        ->assertSee(__('ui.admin_bloom_pass_xp'))
        ->assertSee('35')
        ->assertSee('Seed Carrot')
        ->assertSee('1/3')
        ->assertSee('id="admin-bloom-coins"', false)
        ->assertSee('id="admin-bloom-fragments"', false)
        ->assertSee('id="admin-bloom-keys"', false)
        ->assertSee('id="admin-bloom-xpCrates"', false);
});

it('shows translated plant names in the Bloom catalog for each locale', function () {
    $admin = User::factory()->create(['id' => 1]);

    foreach (['id', 'en', 'ja'] as $locale) {
        app()->setLocale($locale);
        $translations = require lang_path($locale.'/ui.php');
        $sourceToKey = array_flip($translations['bloom_text_sources']);
        $potatoKey = $sourceToKey['Potato'];
        $potatoName = $translations['bloom_text'][$potatoKey];

        Livewire::actingAs($admin)->test(AdminBloomGarden::class)
            ->call('switchTab', 'settings')
            ->assertSee($potatoName, false);
    }
});

it('keeps the game settings and player management tabs separate', function () {
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)->test(AdminBloomGarden::class)
        ->assertDontSee('id="admin-bloom-settings-panel"', false)
        ->assertDontSee('id="admin-bloom-players-panel"', false)
        ->call('switchTab', 'settings')
        ->assertSee('id="admin-bloom-settings-panel"', false)
        ->assertDontSee('id="admin-bloom-players-panel"', false)
        ->call('switchTab', 'settings')
        ->assertDontSee('id="admin-bloom-settings-panel"', false)
        ->call('switchTab', 'players')
        ->assertSee('id="admin-bloom-players-panel"', false)
        ->assertDontSee('id="admin-bloom-settings-panel"', false)
        ->call('switchTab', 'settings')
        ->assertSee('id="admin-bloom-settings-panel"', false)
        ->assertDontSee('id="admin-bloom-players-panel"', false);
});

it('does not query Bloom player saves until the player tab is opened', function () {
    $admin = User::factory()->create(['id' => 1]);
    $saveQueries = 0;

    DB::listen(function (QueryExecuted $query) use (&$saveQueries): void {
        if (str_contains(strtolower($query->sql), 'bloom_garden_saves')) {
            $saveQueries++;
        }
    });

    $component = Livewire::actingAs($admin)->test(AdminBloomGarden::class)
        ->assertDontSee('id="admin-bloom-players-panel"', false);
    expect($saveQueries)->toBe(0);

    $component->call('switchTab', 'players')->assertSee('id="admin-bloom-players-panel"', false);
    expect($saveQueries)->toBeGreaterThan(0);

    $queriesAfterOpen = $saveQueries;
    $component->call('switchTab', 'players')->assertDontSee('id="admin-bloom-players-panel"', false);
    expect($saveQueries)->toBe($queriesAfterOpen);
});

it('saves global Bloom game settings and passes them to the game runtime', function () {
    $admin = User::factory()->create(['id' => 1]);
    Livewire::actingAs($admin)->test(AdminBloomGarden::class)
        ->set('gameSettings.plants.carrot.growTime', 8)
        ->set('gameSettings.plants.carrot.sellPrice', 20)
        ->set('gameSettings.crates.paid.costAmount', 700)
        ->set('gameSettings.pass.xpPerLevel', 120)
        ->set('gameSettings.pass.freeRewards.0.amount', 250)
        ->set('gameSettings.questTargets.harvest.0', 6)
        ->set('gameSettings.questTargets.harvest.1', 24)
        ->call('saveGameSettings')
        ->assertHasNoErrors()
        ->assertSee(__('ui.admin_bloom_settings_saved'));

    expect(data_get(BloomGameSetting::current(), 'plants.carrot.growTime'))->toBe(8)
        ->and(data_get(BloomGameSetting::current(), 'crates.paid.costAmount'))->toBe(700)
        ->and(data_get(BloomGameSetting::current(), 'pass.xpPerLevel'))->toBe(120)
        ->and(data_get(BloomGameSetting::current(), 'pass.freeRewards.0.amount'))->toBe(250);

    $player = User::factory()->create();
    $this->actingAs($player)->get(route('bloom'))
        ->assertOk()
        ->assertSee('data-game-settings=', false);
});

it('rejects unsafe or unknown Bloom game settings', function () {
    $admin = User::factory()->create(['id' => 1]);

    Livewire::actingAs($admin)->test(AdminBloomGarden::class)
        ->set('gameSettings.plants.carrot.name', '<img src=x>')
        ->call('saveGameSettings')
        ->assertHasErrors('gameSettings');

    Livewire::actingAs($admin)->test(AdminBloomGarden::class)
        ->set('gameSettings.runScript', 'bad')
        ->call('saveGameSettings')
        ->assertHasErrors('gameSettings');

    expect(BloomGameSetting::current())->toBe([]);
});

it('lets the admin update Bloom resources without changing player progress or leaderboard totals', function () {
    $admin = User::factory()->create(['id' => 1]);
    $player = User::factory()->create();
    $originalState = [
        'coins' => 240,
        'fragments' => 12,
        'keys' => 2,
        'xpCrates' => 1,
        'inventory' => ['seed_carrot' => 4],
        'quests' => ['bonusClaimed' => true],
    ];
    $save = BloomGardenSave::query()->create([
        'user_id' => $player->id,
        'game_state' => $originalState,
        'profile' => ['name' => $player->name, 'photoUrl' => null],
        'nickname' => $player->name,
        'total_coins_earned' => 800,
        'season_coins_earned' => 180,
        'season_started_at' => 1_800_000_000_000,
    ]);

    Livewire::actingAs($admin)->test(AdminBloomGarden::class)
        ->call('selectSave', $save->id)
        ->set('coins', 500)
        ->set('fragments', 20)
        ->set('keys', 5)
        ->set('xpCrates', 3)
        ->call('saveResources')
        ->assertHasNoErrors()
        ->assertSee(__('ui.admin_bloom_saved'));

    expect($save->fresh()->game_state)
        ->toMatchArray([
            'coins' => 500,
            'fragments' => 20,
            'keys' => 5,
            'xpCrates' => 3,
            'inventory' => $originalState['inventory'],
            'quests' => $originalState['quests'],
        ])
        ->and($save->fresh()->total_coins_earned)->toBe(800)
        ->and($save->fresh()->season_coins_earned)->toBe(180);
});

it('converts each hundred admin-entered fragments into an XP crate', function () {
    $admin = User::factory()->create(['id' => 1]);
    $player = User::factory()->create();
    $save = BloomGardenSave::query()->create([
        'user_id' => $player->id,
        'game_state' => ['fragments' => 20, 'xpCrates' => 3],
        'profile' => ['name' => $player->name, 'photoUrl' => null],
        'nickname' => $player->name,
        'total_coins_earned' => 0,
        'season_coins_earned' => 0,
        'season_started_at' => 1_800_000_000_000,
    ]);

    Livewire::actingAs($admin)->test(AdminBloomGarden::class)
        ->call('selectSave', $save->id)
        ->set('fragments', 2_047)
        ->call('saveResources')
        ->assertHasNoErrors()
        ->assertSet('fragments', 47)
        ->assertSet('xpCrates', 23);

    expect($save->fresh()->game_state['fragments'])->toBe(47)
        ->and($save->fresh()->game_state['xpCrates'])->toBe(23);
});

it('rejects fragment conversion that would exceed the XP crate limit', function () {
    $admin = User::factory()->create(['id' => 1]);
    $player = User::factory()->create();
    $save = BloomGardenSave::query()->create([
        'user_id' => $player->id,
        'game_state' => ['fragments' => 0, 'xpCrates' => 1_000_000_000],
        'profile' => ['name' => $player->name, 'photoUrl' => null],
        'nickname' => $player->name,
        'total_coins_earned' => 0,
        'season_coins_earned' => 0,
        'season_started_at' => 1_800_000_000_000,
    ]);

    Livewire::actingAs($admin)->test(AdminBloomGarden::class)
        ->call('selectSave', $save->id)
        ->set('fragments', 100)
        ->call('saveResources')
        ->assertHasErrors('xpCrates');

    expect($save->fresh()->game_state['fragments'])->toBe(0)
        ->and($save->fresh()->game_state['xpCrates'])->toBe(1_000_000_000);
});

it('filters Bloom saves by the player account name', function () {
    $admin = User::factory()->create(['id' => 1]);
    $matchingPlayer = User::factory()->create(['name' => 'Rina Kebun']);
    $otherPlayer = User::factory()->create(['name' => 'Dimas']);

    foreach ([$matchingPlayer, $otherPlayer] as $player) {
        BloomGardenSave::query()->create([
            'user_id' => $player->id,
            'game_state' => ['coins' => 10],
            'profile' => ['name' => $player->name, 'photoUrl' => null],
            'nickname' => $player->name,
            'total_coins_earned' => 10,
            'season_coins_earned' => 10,
            'season_started_at' => 1_800_000_000_000,
        ]);
    }

    Livewire::actingAs($admin)->test(AdminBloomGarden::class)
        ->call('switchTab', 'players')
        ->set('search', 'Rina')
        ->assertSee('Rina Kebun')
        ->assertDontSee('Dimas');
});

it('validates Bloom resource adjustments before saving', function () {
    $admin = User::factory()->create(['id' => 1]);
    $player = User::factory()->create();
    $save = BloomGardenSave::query()->create([
        'user_id' => $player->id,
        'game_state' => ['coins' => 100, 'totalCoinsEarned' => 100, 'season' => ['coinsEarned' => 25]],
        'profile' => ['name' => $player->name, 'photoUrl' => null],
        'nickname' => $player->name,
        'total_coins_earned' => 100,
        'season_coins_earned' => 25,
        'season_started_at' => 1_800_000_000_000,
    ]);

    Livewire::actingAs($admin)->test(AdminBloomGarden::class)
        ->call('selectSave', $save->id)
        ->set('coins', -1)
        ->call('saveResources')
        ->assertHasErrors('coins');

    expect($save->fresh()->game_state['coins'])->toBe(100);
});
