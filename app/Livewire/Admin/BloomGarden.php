<?php

namespace App\Livewire\Admin;

use App\Models\BloomGameSetting;
use App\Models\BloomGardenSave;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class BloomGarden extends Component
{
    use WithPagination;

    public string $search = '';

    public string $activeTab = '';

    #[Locked]
    public ?int $selectedSaveId = null;

    public int $coins = 0;

    public int $fragments = 0;

    public int $keys = 0;

    public int $xpCrates = 0;

    /** @var array<string, mixed> */
    public array $gameSettings = [];

    public function mount(): void
    {
        $this->authorizeAdmin();
        $settings = BloomGameSetting::current();
        $this->gameSettings = array_replace_recursive(config('bloom-game'), $settings);
        $this->convertSettingsForForm();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->selectedSaveId = null;
    }

    public function switchTab(string $tab): void
    {
        $this->authorizeAdmin();
        abort_unless(in_array($tab, ['settings', 'players'], true), 404);
        $this->activeTab = $this->activeTab === $tab ? '' : $tab;
    }

    public function selectSave(int $saveId): void
    {
        $this->authorizeAdmin();
        $save = BloomGardenSave::query()->with('user')->findOrFail($saveId);
        $this->selectedSaveId = $save->id;
        $this->activeTab = 'players';
        $this->fillResources($save->game_state ?? []);
    }

    public function saveResources(): void
    {
        $this->authorizeAdmin();
        $validated = $this->validate([
            'coins' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'fragments' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'keys' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'xpCrates' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ]);

        $save = $this->selectedSave();
        $gameState = $save->game_state ?? [];
        $additionalCrates = intdiv((int) $validated['fragments'], 100);
        $xpCrates = (int) $validated['xpCrates'] + $additionalCrates;

        if ($xpCrates > 1_000_000_000) {
            throw ValidationException::withMessages([
                'xpCrates' => __('ui.admin_bloom_xp_crate_limit'),
            ]);
        }

        foreach (['coins', 'keys'] as $resource) {
            $gameState[$resource] = (int) $validated[$resource];
        }
        $gameState['fragments'] = (int) $validated['fragments'] % 100;
        $gameState['xpCrates'] = $xpCrates;
        $save->game_state = $gameState;
        $save->save();
        $this->fragments = $gameState['fragments'];
        $this->xpCrates = $xpCrates;

        session()->flash('status', __('ui.admin_bloom_saved'));
    }

    public function saveGameSettings(): void
    {
        $this->authorizeAdmin();
        $allowedKeys = [
            'plants', 'fieldStages', 'secondFieldPrice', 'toolShop', 'crates', 'weatherBonuses',
            'weatherDurationMinutes', 'mutationPercent', 'bonusKeyDropPercent', 'questTargets', 'questRefreshMinutes',
            'questRerollMaxPerDay', 'questAllDoneBonus', 'pass', 'seasonLengthDays', 'seasonRewards',
            'seasonParticipationReward', 'shopRefreshMinutes', 'wheel', 'prismaticCrateKeyCost', 'autoSellerPrice',
        ];

        if (array_diff(array_keys($this->gameSettings), $allowedKeys)) {
            throw ValidationException::withMessages(['gameSettings' => __('ui.admin_bloom_settings_invalid')]);
        }

        $this->validateSettingsTree($this->gameSettings);
        $settings = $this->gameSettings;
        $this->convertSettingsForStorage($settings);
        BloomGameSetting::store($settings);
        session()->flash('status', __('ui.admin_bloom_settings_saved'));
    }

    private function convertSettingsForForm(): void
    {
        foreach ($this->gameSettings['crates'] as &$crate) {
            $crate['cooldownMinutes'] = intdiv((int) ($crate['cooldownMs'] ?? 0), 60_000);
            unset($crate['cooldownMs']);
        }
        unset($crate);
        $this->gameSettings['weatherDurationMinutes'] = intdiv((int) $this->gameSettings['weatherDurationMs'], 60_000);
        unset($this->gameSettings['weatherDurationMs']);
        $this->gameSettings['mutationPercent'] = (int) round($this->gameSettings['mutationChance'] * 100);
        unset($this->gameSettings['mutationChance']);
        $this->gameSettings['bonusKeyDropPercent'] = (int) round($this->gameSettings['bonusKeyDropChance'] * 100);
        unset($this->gameSettings['bonusKeyDropChance']);
        $this->gameSettings['seasonLengthDays'] = intdiv((int) $this->gameSettings['seasonLengthMs'], 86_400_000);
        unset($this->gameSettings['seasonLengthMs']);
        $this->gameSettings['shopRefreshMinutes'] = intdiv((int) $this->gameSettings['shopRefreshMs'], 60_000);
        unset($this->gameSettings['shopRefreshMs']);
        $this->gameSettings['questRefreshMinutes'] = intdiv((int) $this->gameSettings['questRefreshMs'], 60_000);
        unset($this->gameSettings['questRefreshMs']);
        $this->gameSettings['wheel']['regenMinutes'] = intdiv((int) $this->gameSettings['wheel']['regenMs'], 60_000);
        unset($this->gameSettings['wheel']['regenMs']);
        $this->gameSettings['wheel']['slotRefreshHours'] = intdiv((int) $this->gameSettings['wheel']['slotRefreshMs'], 3_600_000);
        unset($this->gameSettings['wheel']['slotRefreshMs']);
    }

    /** @param array<string, mixed> $settings */
    private function convertSettingsForStorage(array &$settings): void
    {
        foreach ($settings['crates'] as &$crate) {
            $crate['cooldownMs'] = max(0, (int) ($crate['cooldownMinutes'] ?? 0)) * 60_000;
            unset($crate['cooldownMinutes']);
        }
        unset($crate);
        $settings['weatherDurationMs'] = max(1, (int) ($settings['weatherDurationMinutes'] ?? 10)) * 60_000;
        unset($settings['weatherDurationMinutes']);
        $settings['mutationChance'] = max(0, min(100, (int) ($settings['mutationPercent'] ?? 30))) / 100;
        unset($settings['mutationPercent']);
        $settings['bonusKeyDropChance'] = max(0, min(100, (int) ($settings['bonusKeyDropPercent'] ?? 5))) / 100;
        unset($settings['bonusKeyDropPercent']);
        $settings['seasonLengthMs'] = max(1, (int) ($settings['seasonLengthDays'] ?? 1)) * 86_400_000;
        unset($settings['seasonLengthDays']);
        $settings['shopRefreshMs'] = max(1, (int) ($settings['shopRefreshMinutes'] ?? 10)) * 60_000;
        unset($settings['shopRefreshMinutes']);
        $settings['questRefreshMs'] = max(1, (int) ($settings['questRefreshMinutes'] ?? 30)) * 60_000;
        unset($settings['questRefreshMinutes']);
        $settings['wheel']['regenMs'] = max(1, (int) ($settings['wheel']['regenMinutes'] ?? 40)) * 60_000;
        unset($settings['wheel']['regenMinutes']);
        $settings['wheel']['slotRefreshMs'] = max(1, (int) ($settings['wheel']['slotRefreshHours'] ?? 24)) * 3_600_000;
        unset($settings['wheel']['slotRefreshHours']);
    }

    private function validateSettingsTree(mixed $value, int $depth = 0): void
    {
        if ($depth > 8) {
            throw ValidationException::withMessages(['gameSettings' => __('ui.admin_bloom_settings_invalid')]);
        }

        if (is_array($value)) {
            if (count($value) > 500) {
                throw ValidationException::withMessages(['gameSettings' => __('ui.admin_bloom_settings_invalid')]);
            }

            foreach ($value as $key => $item) {
                if (is_string($key) && (! preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $key))) {
                    throw ValidationException::withMessages(['gameSettings' => __('ui.admin_bloom_settings_invalid')]);
                }
                $this->validateSettingsTree($item, $depth + 1);
            }

            return;
        }

        if (is_string($value) && (mb_strlen($value) > 120 || str_contains($value, '<') || str_contains($value, '>'))) {
            throw ValidationException::withMessages(['gameSettings' => __('ui.admin_bloom_settings_invalid')]);
        }

        if (is_float($value) && (! is_finite($value) || abs($value) > 1_000_000_000)) {
            throw ValidationException::withMessages(['gameSettings' => __('ui.admin_bloom_settings_invalid')]);
        }

        if (is_int($value) && abs($value) > 1_000_000_000) {
            throw ValidationException::withMessages(['gameSettings' => __('ui.admin_bloom_settings_invalid')]);
        }

        if (! is_null($value) && ! is_bool($value) && ! is_string($value) && ! is_numeric($value)) {
            throw ValidationException::withMessages(['gameSettings' => __('ui.admin_bloom_settings_invalid')]);
        }
    }

    /** @param array<string, mixed> $gameState */
    private function fillResources(array $gameState): void
    {
        $this->coins = (int) ($gameState['coins'] ?? 0);
        $this->fragments = (int) ($gameState['fragments'] ?? 0);
        $this->keys = (int) ($gameState['keys'] ?? 0);
        $this->xpCrates = (int) ($gameState['xpCrates'] ?? 0);
        $this->resetValidation();
    }

    private function selectedSave(): BloomGardenSave
    {
        abort_if($this->selectedSaveId === null, 404);

        return BloomGardenSave::query()->with('user')->findOrFail($this->selectedSaveId);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::id() === 1, 403);
    }

    public function render(): View
    {
        $this->authorizeAdmin();

        $saves = collect();
        $selectedSave = null;
        $gameState = [];
        $fields = collect();
        $inventory = collect();

        if ($this->activeTab === 'players') {
            $saves = BloomGardenSave::query()
                ->with('user:id,name')
                ->when(trim($this->search) !== '', function ($query): void {
                    $term = '%'.addcslashes(trim($this->search), '%_\\').'%';
                    $query->whereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', $term))
                        ->orWhere('nickname', 'like', $term);
                })
                ->orderByDesc('updated_at')
                ->paginate(12);

            $selectedSave = $this->selectedSaveId
                ? BloomGardenSave::query()->with('user')->find($this->selectedSaveId)
                : null;
            $gameState = $selectedSave->game_state ?? [];
            $fieldStates = is_array($gameState['fields'] ?? null) ? $gameState['fields'] : [];
            $fields = collect($fieldStates)->map(function (array $field, int $index): array {
                $plots = is_array($field['plots'] ?? null) ? $field['plots'] : [];

                return [
                    'name' => __('ui.admin_bloom_field_number', ['number' => $index + 1]),
                    'plots' => count($plots),
                    'planted' => collect($plots)->filter()->count(),
                    'unlocked' => (bool) ($field['unlocked'] ?? $index === 0),
                    'level' => (int) ($field['level'] ?? 0),
                ];
            })->values();
            $inventoryItems = is_array($gameState['inventory'] ?? null) ? $gameState['inventory'] : [];
            $inventory = collect($inventoryItems)
                ->filter(fn ($count): bool => is_numeric($count) && (int) $count > 0)
                ->map(fn ($count, $item): array => ['name' => str($item)->replace('_', ' ')->headline()->toString(), 'count' => (int) $count])
                ->values();
        }
        $locale = in_array(app()->getLocale(), ['id', 'en', 'ja'], true) ? app()->getLocale() : 'id';
        $translations = require lang_path($locale.'/ui.php');
        $plantNameKeys = array_flip($translations['bloom_text_sources'] ?? []);
        $plants = $this->gameSettings['plants'] ?? [];
        $plants = is_array($plants) ? $plants : [];
        $plantNames = collect($plants)->mapWithKeys(function (array $plant, string $key) use ($translations, $plantNameKeys): array {
            $sourceName = $plant['name'] ?? str($key)->headline()->toString();
            $translationKey = $plantNameKeys[$sourceName] ?? null;

            return [$key => $translationKey ? ($translations['bloom_text'][$translationKey] ?? $sourceName) : $sourceName];
        });

        return view('livewire.admin.bloom-garden', compact('saves', 'selectedSave', 'gameState', 'fields', 'inventory', 'plantNames'));
    }
}
