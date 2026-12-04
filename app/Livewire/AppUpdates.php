<?php

namespace App\Livewire;

use App\Models\AppRelease;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class AppUpdates extends Component
{
    use WithPagination;

    #[Url(as: 'release')]
    public ?int $releaseId = null;

    public function showRelease(int $releaseId): void
    {
        AppRelease::query()->whereNotNull('published_at')->findOrFail($releaseId);
        $this->releaseId = $releaseId;
    }

    public function clearRelease(): void
    {
        $this->releaseId = null;
    }

    public function render(): View
    {
        $locale = app()->getLocale();
        $selectedRelease = $this->releaseId === null
            ? null
            : AppRelease::query()->whereNotNull('published_at')->findOrFail($this->releaseId);
        $releases = AppRelease::query()->whereNotNull('published_at')->latest('published_at')->paginate(10);
        $releaseItems = $releases->getCollection()->map(fn (AppRelease $release): array => $this->releaseViewData($release, $locale));
        $selectedReleaseData = $selectedRelease ? $this->releaseViewData($selectedRelease, $locale) : null;

        return view('livewire.app-updates', compact('releases', 'releaseItems', 'selectedReleaseData'));
    }

    /** @return array{release: AppRelease, new: list<string>, changed: list<string>, removed: list<string>} */
    private function releaseViewData(AppRelease $release, string $locale): array
    {
        $features = [];
        foreach (['new' => 'new_features', 'changed' => 'changed_features', 'removed' => 'removed_features'] as $key => $field) {
            $features[$key] = $release->{$field}[$locale] ?? $release->{$field}['id'] ?? [];
        }

        return ['release' => $release, ...$features];
    }
}
