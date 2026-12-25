<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BloomLeaderboardApiRequest;
use App\Http\Requests\Api\V1\SaveBloomStateApiRequest;
use App\Models\BloomFantasySave;
use App\Models\BloomGameSetting;
use App\Models\BloomGardenSave;
use App\Services\BloomActionService;
use App\Services\BloomLeaderboardService;
use App\Services\BloomProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BloomController extends Controller
{
    public function rankings(BloomLeaderboardApiRequest $request, BloomLeaderboardService $rankings): JsonResponse
    {
        return response()->json(['data' => $rankings->get($request->user(), $request->validated('period'))]);
    }

    public function save(SaveBloomStateApiRequest $request, BloomProgressService $progress): JsonResponse
    {
        $state = $progress->save(
            $request->user(),
            json_encode($request->validated('state'), JSON_THROW_ON_ERROR),
        );

        return response()->json(['data' => ['state' => $state]], 200);
    }

    public function action(Request $request, BloomActionService $actions, BloomProgressService $progress): JsonResponse
    {
        $data = $request->validate([
            'revision' => 'required|string|size:64',
            'action' => 'required|string|in:buy_essence,buy_pass,buy_auto_seller,buy_tool,buy_seed,expand_field,unlock_field,train,skill,attribute,toggle_party',
            'index' => 'required_if:action,buy_seed,expand_field|integer|min:0',
            'tool' => 'required_if:action,buy_tool|in:wateringcan,shovel',
            'spirit' => 'required_if:action,train,skill,attribute,toggle_party|in:sprout_fox,dew_deer,cinder_cat,storm_hare,moon_owl,prism_dragon',
            'attribute' => 'required_if:action,attribute|in:hp,attack,defense',
        ]);
        $state = $actions->apply($request->user(), $data, $progress);

        return response()->json(['data' => ['state' => $state, 'revision' => BloomActionService::revision($state)]]);
    }

    public function state(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $save = BloomGardenSave::query()->where('user_id', $userId)->first();
        $fantasySave = BloomFantasySave::query()->where('user_id', $userId)->first();
        $gameState = $save ? $save->game_state : [];
        $gameState['fantasy'] = $fantasySave ? $fantasySave->fantasy_state : ($gameState['fantasy'] ?? $this->defaultFantasyState());

        return response()->json(['data' => [
            'state' => $gameState,
            'revision' => BloomActionService::revision($gameState),
            'settings' => array_replace_recursive(config('bloom-game'), BloomGameSetting::current()),
            'updated_at' => $save?->updated_at?->toISOString(),
        ]]);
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
