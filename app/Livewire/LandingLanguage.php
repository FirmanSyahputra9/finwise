<?php

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Component;

class LandingLanguage extends Component
{
    public string $language = 'id';

    public function mount(): void
    {
        $this->language = session('locale', 'id');
    }

    public function updatedLanguage(string $language): void
    {
        if (! in_array($language, ['id', 'en', 'ja'], true)) {
            $this->language = session('locale', 'id');

            return;
        }

        session(['locale' => $language]);
        app()->setLocale($language);
        $this->redirect(route('home'), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.landing.language');
    }
}
