<?php

namespace App\Services;

use App\Models\BloomFantasySave;
use App\Models\BloomGameSetting;
use App\Models\BloomGardenSave;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BloomActionService
{
    /** @param array<string,mixed> $state */
    public static function revision(array $state): string
    {
        return hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
    }

    /** @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function apply(User $user, array $data, BloomProgressService $progress): array
    {
        return DB::transaction(function () use ($user, $data, $progress): array {
            $garden = BloomGardenSave::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $save = BloomFantasySave::query()->where('user_id', $user->id)->lockForUpdate()->first();
            $state = $garden->game_state;
            $state['fantasy'] = $save->fantasy_state ?? $state['fantasy'] ?? [];
            abort_unless(self::revision($state) === $data['revision'], 409);
            $settings = array_replace_recursive(config('bloom-game'), BloomGameSetting::current());
            $action = $data['action'];
            $price = 0;
            switch ($action) {
                case 'buy_essence':
                    $price = 5000;
                    $state['fantasy']['essence'] = ($state['fantasy']['essence'] ?? 0) + 5;
                    abort_if($state['fantasy']['essence'] > 1000000, 409);
                    break;
                case 'buy_auto_seller':
                    abort_if((bool) ($state['hasAutoSeller'] ?? false), 409);
                    $price = $settings['autoSellerPrice'];
                    $state['hasAutoSeller'] = true;
                    break;
                case 'buy_pass':
                    abort_if((bool) ($state['pass']['paidUnlocked'] ?? false), 409);
                    $price = $settings['pass']['unlockPrice'];
                    $state['pass']['paidUnlocked'] = true;
                    break;
                case 'buy_seed':
                    $index = (int) $data['index'];
                    $item = $state['shopState']['seeds'][$index] ?? null;
                    $plant = $item['plantKey'] ?? null;
                    abort_unless(is_string($plant) && isset($settings['plants'][$plant]) && is_numeric($item['qty'] ?? null) && $item['qty'] >= 1, 409);
                    $price = $settings['plants'][$plant]['seedPrice'];
                    $state['shopState']['seeds'][$index]['qty']--;
                    $this->increment($state, 'seed_'.$plant);
                    break;
                case 'buy_tool':
                    $tool = array_column($settings['toolShop'], null, 'id')[$data['tool']] ?? null;
                    $water = $data['tool'] === 'wateringcan';
                    $stock = $water ? 'toolWater' : 'toolShovel';
                    abort_unless(is_array($tool) && is_numeric($state['shopState'][$stock] ?? null) && $state['shopState'][$stock] >= 1, 409);
                    $price = $tool['price'];
                    $state['shopState'][$stock]--;
                    $this->increment($state, $water ? 'tool_water' : 'tool_shovel');
                    break;
                case 'expand_field':
                case 'unlock_field':
                    $unlock = $action === 'unlock_field';
                    $index = $unlock ? 1 : (int) $data['index'];
                    abort_unless($index <= 1 && is_array($state['fields'][$index] ?? null), 409);
                    $field = $state['fields'][$index];
                    if ($unlock) {
                        abort_if(($field['unlocked'] ?? false) || ($state['fields'][0]['level'] ?? 0) < count($settings['fieldStages']) - 1, 409);
                        $price = $settings['secondFieldPrice'];
                        $field['unlocked'] = true;
                        $field['level'] = 0;
                    } else {
                        abort_unless(($field['unlocked'] ?? false) && is_int($field['level'] ?? null), 409);
                        $field['level']++;
                        $price = $settings['fieldStages'][$field['level']]['price'] ?? null;
                        abort_if($price === null, 409);
                    }
                    abort_unless(is_array($field['plots'] ?? []), 409);
                    $field['plots'] = array_pad($field['plots'] ?? [], (int) $settings['fieldStages'][$field['level']]['plots'], null);
                    $state['fields'][$index] = $field;
                    break;
                default:
                    $state['fantasy'] = $this->spirit($state['fantasy'], $data);
            }
            abort_unless(is_numeric($price) && $price >= 0 && $state['coins'] >= $price, 409);
            $state['coins'] -= (int) $price;

            return $progress->save($user, json_encode($state, JSON_THROW_ON_ERROR));
        });
    }

    /** @param array<string,mixed> $state */
    private function increment(array &$state, string $key): void
    {
        $count = $state['inventory'][$key] ?? 0;
        abort_unless(is_int($count) && $count >= 0, 409);
        $state['inventory'][$key] = $count + 1;
    }

    /** @param array<string,mixed> $fantasy
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>
     */
    private function spirit(array $fantasy, array $data): array
    {
        $id = $data['spirit'];
        $copies = (int) ($fantasy['creatures'][$id] ?? 0);
        $level = (int) ($fantasy['levels'][$id] ?? 1);
        abort_if(! empty($fantasy['battle']) || $copies < 1 || $level < 1, 409);
        switch ($data['action']) {
            case 'train':
                abort_if($level >= 100 || ($fantasy['essence'] ?? 0) < $level * 3, 409);
                $fantasy['essence'] -= $level * 3;
                $fantasy['levels'][$id] = $level + 1;
                break;
            case 'skill':
                $skill = (int) ($fantasy['skillLevels'][$id] ?? 1);
                abort_if($skill < 1 || $skill >= 20 || $copies <= $skill, 409);
                $fantasy['creatures'][$id] -= $skill;
                $fantasy['skillLevels'][$id] = $skill + 1;
                break;
            case 'attribute':
                $stats = $fantasy['attributes'][$id] ?? [];
                abort_if(array_sum($stats) >= $level - 1, 409);
                $attr = $data['attribute'];
                $fantasy['attributes'][$id][$attr] = ($stats[$attr] ?? 0) + 1;
                break;
            case 'toggle_party':
                $party = $fantasy['party'] ?? [];
                $party = in_array($id, $party, true) ? array_values(array_diff($party, [$id])) : [...$party, $id];
                abort_if(count($party) > 3, 409);
                $fantasy['party'] = $party;
                break;
        }

        return $fantasy;
    }
}
