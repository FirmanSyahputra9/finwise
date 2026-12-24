<?php

namespace App\Livewire\Admin;

use App\Models\AppRelease;
use App\Models\User;
use App\Notifications\AppReleaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class AppReleases extends Component
{
    public string $version = '';

    public string $title = '';

    /** @var array<string, array<string, string>> */
    public array $features = [];

    #[Locked]
    public ?int $editingReleaseId = null;

    #[Locked]
    public bool $formOpen = false;

    public function mount(): void
    {
        $this->authorizeAdmin();
        $this->resetForm();
    }

    public function create(): void
    {
        $this->authorizeAdmin();
        $this->editingReleaseId = null;
        $this->formOpen = true;
        $this->resetForm();
    }

    public function edit(int $releaseId): void
    {
        $this->authorizeAdmin();
        $release = AppRelease::query()->findOrFail($releaseId);
        $this->formOpen = true;
        $this->editingReleaseId = $release->id;
        $this->version = $release->version;
        $this->title = $release->title;
        foreach (['new_features', 'changed_features', 'removed_features'] as $field) {
            $kind = str_replace('_features', '', $field);
            foreach (['id', 'en', 'ja'] as $locale) {
                $this->features[$locale][$kind] = implode("\n", $release->{$field}[$locale] ?? []);
            }
        }
    }

    public function save(): void
    {
        $this->authorizeAdmin();
        $release = $this->editingReleaseId ? AppRelease::query()->findOrFail($this->editingReleaseId) : null;
        $validated = $this->validate([
            'version' => ['required', 'string', 'max:32', Rule::unique('app_releases', 'version')->ignore($release?->id)],
            'title' => ['required', 'string', 'max:160'],
            'features.id.new' => ['nullable', 'string', 'max:5000'],
            'features.id.changed' => ['nullable', 'string', 'max:5000'],
            'features.id.removed' => ['nullable', 'string', 'max:5000'],
            'features.en.new' => ['nullable', 'string', 'max:5000'],
            'features.en.changed' => ['nullable', 'string', 'max:5000'],
            'features.en.removed' => ['nullable', 'string', 'max:5000'],
            'features.ja.new' => ['nullable', 'string', 'max:5000'],
            'features.ja.changed' => ['nullable', 'string', 'max:5000'],
            'features.ja.removed' => ['nullable', 'string', 'max:5000'],
        ]);

        $featureData = [];
        foreach (['new', 'changed', 'removed'] as $kind) {
            foreach (['id', 'en', 'ja'] as $locale) {
                $featureData[$kind][$locale] = $this->lines($validated['features'][$locale][$kind] ?? '');
            }
        }

        $newlyPublished = $release === null;
        $release ??= new AppRelease;
        $release->fill([
            'version' => $validated['version'],
            'title' => $validated['title'],
            'new_features' => $featureData['new'],
            'changed_features' => $featureData['changed'],
            'removed_features' => $featureData['removed'],
            'published_at' => $release->published_at ?? now(),
            'created_by' => $release->created_by ?? Auth::id(),
        ])->save();

        if ($newlyPublished) {
            User::query()->select(['id'])->chunkById(100, function ($users) use ($release): void {
                foreach ($users as $user) {
                    $user->notify(new AppReleaseNotification($release));
                }
            });
        }

        $this->editingReleaseId = null;
        $this->formOpen = false;
        $this->resetForm();
        session()->flash('status', $newlyPublished ? __('ui.app_release_published') : __('ui.app_release_saved'));
    }

    public function cancelEdit(): void
    {
        $this->editingReleaseId = null;
        $this->formOpen = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function render(): View
    {
        $this->authorizeAdmin();
        $releases = AppRelease::query()->latest('published_at')->paginate(10);

        return view('livewire.admin.app-releases', compact('releases'));
    }

    private function resetForm(): void
    {
        $this->version = '';
        $this->title = '';
        $this->features = [];
        foreach (['id', 'en', 'ja'] as $locale) {
            foreach (['new', 'changed', 'removed'] as $kind) {
                $this->features[$locale][$kind] = '';
            }
        }
    }

    /** @return list<string> */
    private function lines(string $text): array
    {
        return array_values(collect(preg_split('/\R/u', trim($text)) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter(fn (string $line): bool => $line !== '')
            ->take(30)
            ->values()
            ->all());
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::id() === 1, 403);
    }
}
