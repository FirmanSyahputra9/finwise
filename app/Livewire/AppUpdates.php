<?php

namespace App\Livewire;

use App\Support\ReleaseLogRepository;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class AppUpdates extends Component
{
    #[Url(as: 'release')]
    public ?string $releaseVersion = null;

    public function showRelease(string $version, ReleaseLogRepository $releases): void
    {
        abort_unless($releases->find($version) !== null, 404);
        $this->releaseVersion = $version;
    }

    public function clearRelease(): void
    {
        $this->releaseVersion = null;
    }

    public function render(ReleaseLogRepository $repository): View
    {
        $releaseItems = $repository->all();
        $selectedReleaseData = $this->releaseVersion === null ? null : $repository->find($this->releaseVersion);
        abort_if($this->releaseVersion !== null && $selectedReleaseData === null, 404);

        return view('livewire.app-updates', compact('releaseItems', 'selectedReleaseData'));
    }
}
