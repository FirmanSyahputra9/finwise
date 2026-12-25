<?php

namespace App\Services;

use App\Models\BloomFantasySave;
use App\Models\BloomGardenSave;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BloomProgressService
{
    /** @return array<string, mixed> */
    public function save(User $user, string $gameStateJson): array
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
            'gameState.fantasy' => ['sometimes', 'array'],
            'gameState.fantasy.hunts' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'gameState.fantasy.lastHuntAt' => ['sometimes', 'integer', 'min:0'],
            'gameState.fantasy.creatures' => ['sometimes', 'array:sprout_fox,dew_deer,cinder_cat,storm_hare,moon_owl,prism_dragon'],
            'gameState.fantasy.creatures.*' => ['integer', 'min:0', 'max:100000'],
            'gameState.fantasy.levels' => ['sometimes', 'array:sprout_fox,dew_deer,cinder_cat,storm_hare,moon_owl,prism_dragon'],
            'gameState.fantasy.levels.*' => ['integer', 'between:1,100'],
            'gameState.fantasy.skillLevels' => ['sometimes', 'array:sprout_fox,dew_deer,cinder_cat,storm_hare,moon_owl,prism_dragon'],
            'gameState.fantasy.skillLevels.*' => ['integer', 'between:1,20'],
            'gameState.fantasy.attributes' => ['sometimes', 'array:sprout_fox,dew_deer,cinder_cat,storm_hare,moon_owl,prism_dragon'],
            'gameState.fantasy.attributes.*' => ['array:hp,attack,defense'],
            'gameState.fantasy.attributes.*.hp' => ['sometimes', 'integer', 'between:0,99'],
            'gameState.fantasy.attributes.*.attack' => ['sometimes', 'integer', 'between:0,99'],
            'gameState.fantasy.attributes.*.defense' => ['sometimes', 'integer', 'between:0,99'],
            'gameState.fantasy.party' => ['sometimes', 'array', 'max:3'],
            'gameState.fantasy.party.*' => ['string', 'distinct', 'in:sprout_fox,dew_deer,cinder_cat,storm_hare,moon_owl,prism_dragon'],
            'gameState.fantasy.wins' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'gameState.fantasy.essence' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'gameState.fantasy.buff' => ['sometimes', 'nullable', 'array'],
            'gameState.fantasy.buff.attack' => ['required_with:gameState.fantasy.buff', 'integer', 'between:0,50'],
            'gameState.fantasy.buff.heal' => ['required_with:gameState.fantasy.buff', 'integer', 'between:0,100'],
            'gameState.fantasy.buff.plant' => ['required_with:gameState.fantasy.buff', 'string', 'in:carrot,wheat,tomato,potato,bean,corn,onion,melon,strawberry,cherry,blueberry,pepper,eggplant,lemon,pear,kiwi,cactus,pineapple,peach,watermelon,coconut,dragonfruit,starfruit,goldapple,lotus,grape,avocado,mango,nut,orange,moonflower,crystallotus,prismsakura'],
            'gameState.fantasy.battle' => ['sometimes', 'nullable', 'array'],
            'gameState.fantasy.battle.boss' => ['required_with:gameState.fantasy.battle', 'string', 'in:bramble_guardian,ember_wyrm,prism_titan'],
            'gameState.fantasy.battle.hp' => ['required_with:gameState.fantasy.battle', 'integer', 'min:0', 'max:10000'],
            'gameState.fantasy.battle.maxHp' => ['required_with:gameState.fantasy.battle', 'integer', 'min:1', 'max:10000'],
            'gameState.fantasy.battle.bossHp' => ['required_with:gameState.fantasy.battle', 'integer', 'min:0', 'max:10000'],
            'gameState.fantasy.battle.maxBossHp' => ['required_with:gameState.fantasy.battle', 'integer', 'min:1', 'max:10000'],
            'gameState.fantasy.battle.bossLevel' => ['sometimes', 'integer', 'between:1,100'],
            'gameState.fantasy.battle.bossAttack' => ['sometimes', 'integer', 'between:1,1000'],
            'gameState.fantasy.battle.bossMp' => ['sometimes', 'integer', 'between:0,100'],
            'gameState.fantasy.battle.maxBossMp' => ['sometimes', 'integer', 'between:1,100'],
            'gameState.fantasy.battle.bossSkillId' => ['sometimes', 'string', 'in:thorn_slam,inferno_breath,prism_crush'],
            'gameState.fantasy.battle.bossSkillKind' => ['sometimes', 'string', 'in:damage,heal'],
            'gameState.fantasy.battle.bossSkillStyle' => ['sometimes', 'string', 'in:melee,support,ranged,magic,breath,boss'],
            'gameState.fantasy.battle.bossSkillPower' => ['sometimes', 'integer', 'between:1,500'],
            'gameState.fantasy.battle.bossSkillCost' => ['sometimes', 'integer', 'between:1,100'],
            'gameState.fantasy.battle.bossSkillCooldown' => ['sometimes', 'integer', 'between:0,10'],
            'gameState.fantasy.battle.bossSkillCooldownMax' => ['sometimes', 'integer', 'between:1,10'],
            'gameState.fantasy.battle.attack' => ['required_with:gameState.fantasy.battle', 'integer', 'min:0', 'max:5000'],
            'gameState.fantasy.battle.defense' => ['required_with:gameState.fantasy.battle', 'integer', 'min:0', 'max:1000'],
            'gameState.fantasy.battle.attackBonus' => ['sometimes', 'integer', 'min:0', 'max:150'],
            'gameState.fantasy.battle.roster' => ['sometimes', 'array', 'min:1', 'max:3'],
            'gameState.fantasy.battle.roster.*.id' => ['required_with:gameState.fantasy.battle.roster', 'string', 'distinct', 'in:sprout_fox,dew_deer,cinder_cat,storm_hare,moon_owl,prism_dragon'],
            'gameState.fantasy.battle.roster.*.style' => ['sometimes', 'string', 'in:melee,support,ranged,magic,breath'],
            'gameState.fantasy.battle.roster.*.attack' => ['required_with:gameState.fantasy.battle.roster', 'integer', 'min:0', 'max:1000'],
            'gameState.fantasy.battle.roster.*.defense' => ['required_with:gameState.fantasy.battle.roster', 'integer', 'min:0', 'max:1000'],
            'gameState.fantasy.battle.roster.*.hp' => ['required_with:gameState.fantasy.battle.roster', 'integer', 'min:0', 'max:10000'],
            'gameState.fantasy.battle.roster.*.maxHp' => ['required_with:gameState.fantasy.battle.roster', 'integer', 'min:1', 'max:10000'],
            'gameState.fantasy.battle.roster.*.level' => ['sometimes', 'integer', 'between:1,100'],
            'gameState.fantasy.battle.roster.*.mp' => ['sometimes', 'integer', 'between:0,100'],
            'gameState.fantasy.battle.roster.*.maxMp' => ['sometimes', 'integer', 'between:1,100'],
            'gameState.fantasy.battle.roster.*.skillLevel' => ['sometimes', 'integer', 'between:1,20'],
            'gameState.fantasy.battle.roster.*.skillId' => ['sometimes', 'string', 'in:fox_pounce,forest_mend,ember_claw,gale_arrow,lunar_bolt,prism_breath'],
            'gameState.fantasy.battle.roster.*.skillKind' => ['sometimes', 'string', 'in:damage,heal'],
            'gameState.fantasy.battle.roster.*.skillStyle' => ['sometimes', 'string', 'in:melee,support,ranged,magic,breath,boss'],
            'gameState.fantasy.battle.roster.*.skillPower' => ['sometimes', 'integer', 'between:1,1000'],
            'gameState.fantasy.battle.roster.*.skillCost' => ['sometimes', 'integer', 'between:1,100'],
            'gameState.fantasy.battle.roster.*.skillCooldown' => ['sometimes', 'integer', 'between:0,10'],
            'gameState.fantasy.battle.roster.*.skillCooldownMax' => ['sometimes', 'integer', 'between:1,10'],
            'gameState.fantasy.battle.enemies' => ['sometimes', 'array', 'max:2'],
            'gameState.fantasy.battle.enemies.*.id' => ['required_with:gameState.fantasy.battle.enemies', 'string', 'distinct', 'in:enemy_fox,enemy_deer,enemy_cat,enemy_hare,enemy_owl,enemy_drake,enemy_wolf,enemy_treant,enemy_golem'],
            'gameState.fantasy.battle.enemies.*.level' => ['required_with:gameState.fantasy.battle.enemies', 'integer', 'between:1,100'],
            'gameState.fantasy.battle.enemies.*.hp' => ['required_with:gameState.fantasy.battle.enemies', 'integer', 'min:0', 'max:10000'],
            'gameState.fantasy.battle.enemies.*.maxHp' => ['required_with:gameState.fantasy.battle.enemies', 'integer', 'between:1,10000'],
            'gameState.fantasy.battle.enemies.*.attack' => ['required_with:gameState.fantasy.battle.enemies', 'integer', 'between:1,1000'],
            'gameState.fantasy.battle.enemies.*.defense' => ['required_with:gameState.fantasy.battle.enemies', 'integer', 'min:0', 'max:1000'],
            'gameState.fantasy.battle.enemies.*.mp' => ['sometimes', 'integer', 'between:0,100'],
            'gameState.fantasy.battle.enemies.*.maxMp' => ['sometimes', 'integer', 'between:1,100'],
            'gameState.fantasy.battle.enemies.*.skillLevel' => ['sometimes', 'integer', 'between:1,5'],
            'gameState.fantasy.battle.enemies.*.skillId' => ['sometimes', 'string', 'in:enemy_fox_pounce,enemy_deer_mend,enemy_cat_flare,enemy_hare_gale,enemy_owl_moonbolt,enemy_drake_breath,enemy_wolf_howl,enemy_treant_rootslam,enemy_golem_crush'],
            'gameState.fantasy.battle.enemies.*.skillKind' => ['sometimes', 'string', 'in:damage,heal'],
            'gameState.fantasy.battle.enemies.*.skillStyle' => ['sometimes', 'string', 'in:melee,support,ranged,magic,breath,boss'],
            'gameState.fantasy.battle.enemies.*.skillPower' => ['sometimes', 'integer', 'between:1,500'],
            'gameState.fantasy.battle.enemies.*.skillCost' => ['sometimes', 'integer', 'between:1,100'],
            'gameState.fantasy.battle.enemies.*.skillCooldown' => ['sometimes', 'integer', 'between:0,10'],
            'gameState.fantasy.battle.enemies.*.skillCooldownMax' => ['sometimes', 'integer', 'between:1,10'],
            'gameState.fantasy.battle.phase' => ['sometimes', 'string', 'in:player,enemy,boss'],
            'gameState.fantasy.battle.status' => ['sometimes', 'string', 'in:active,victory,defeat'],
            'gameState.fantasy.battle.partyCount' => ['sometimes', 'integer', 'between:1,3'],
            'gameState.fantasy.battle.nextPartyIndex' => ['sometimes', 'integer', 'between:0,3'],
            'gameState.fantasy.battle.nextEnemyIndex' => ['sometimes', 'integer', 'between:0,2'],
            'gameState.fantasy.battle.bossTargetIndex' => ['sometimes', 'integer', 'between:0,3'],
            'gameState.fantasy.battle.round' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
            'gameState.fantasy.battle.actionSequence' => ['sometimes', 'integer', 'min:0', 'max:10000000'],
            'gameState.fantasy.battle.pendingAction' => ['sometimes', 'nullable', 'array'],
            'gameState.fantasy.battle.pendingAction.id' => ['required_with:gameState.fantasy.battle.pendingAction', 'integer', 'min:1'],
            'gameState.fantasy.battle.pendingAction.type' => ['required_with:gameState.fantasy.battle.pendingAction', 'string', 'in:player-attack,player-skill,enemy-attack,enemy-skill,boss-attack,boss-skill,defeat'],
            'gameState.fantasy.battle.pendingAction.damage' => ['required_with:gameState.fantasy.battle.pendingAction', 'integer', 'min:0', 'max:10000'],
            'gameState.fantasy.battle.pendingAction.actorIndex' => ['sometimes', 'integer', 'between:0,2'],
            'gameState.fantasy.battle.pendingAction.actorEnemyIndex' => ['sometimes', 'integer', 'between:0,1'],
            'gameState.fantasy.battle.pendingAction.enemyIndex' => ['sometimes', 'integer', 'between:0,1'],
            'gameState.fantasy.battle.pendingAction.targetIndex' => ['sometimes', 'integer', 'between:0,2'],
            'gameState.fantasy.battle.pendingAction.target' => ['sometimes', 'nullable', 'string', 'in:boss,enemy,spirit'],
            'gameState.fantasy.battle.pendingAction.style' => ['sometimes', 'string', 'in:melee,support,ranged,magic,breath,boss'],
            'gameState.fantasy.battle.pendingAction.critical' => ['sometimes', 'boolean'],
            'gameState.fantasy.battle.pendingAction.heal' => ['sometimes', 'integer', 'min:0', 'max:10000'],
            'gameState.fantasy.battle.pendingAction.skillId' => ['sometimes', 'nullable', 'string', 'in:fox_pounce,forest_mend,ember_claw,gale_arrow,lunar_bolt,prism_breath,enemy_fox_pounce,enemy_deer_mend,enemy_cat_flare,enemy_hare_gale,enemy_owl_moonbolt,enemy_drake_breath,enemy_wolf_howl,enemy_treant_rootslam,enemy_golem_crush,thorn_slam,inferno_breath,prism_crush'],
            'gameState.fantasy.battle.pendingAction.outcome' => ['sometimes', 'nullable', 'string', 'in:victory,defeat'],
            'gameState.fantasy.battle.rewardGranted' => ['sometimes', 'boolean'],
        ])->validate();

        $gameState = $validated['gameState'];
        $gameState['fantasy'] ??= $this->defaultFantasyState();
        $fantasyState = $gameState['fantasy'];
        $photoUrl = $user->profile_photo_path
            ? route('profile.photo.show', ['path' => $user->profile_photo_path])
            : null;

        DB::transaction(function () use ($gameState, $fantasyState, $user, $photoUrl): void {
            BloomGardenSave::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'game_state' => $gameState,
                    'profile' => ['name' => $user->name, 'photoUrl' => $photoUrl],
                    'nickname' => Str::limit($user->name, 24, ''),
                    'total_coins_earned' => (int) $gameState['totalCoinsEarned'],
                    'season_coins_earned' => (int) $gameState['season']['coinsEarned'],
                    'season_started_at' => (int) ($gameState['season']['startedAt'] ?? 0),
                ],
            );

            BloomFantasySave::query()->updateOrCreate(
                ['user_id' => $user->id],
                ['fantasy_state' => $fantasyState],
            );
        });

        return $gameState;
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
