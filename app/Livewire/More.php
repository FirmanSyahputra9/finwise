<?php

namespace App\Livewire;

use App\Models\QuizRoom;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class More extends Component
{
    public function render(): View
    {
        $userId = (int) Auth::id();
        $unfinishedActiveRoomCount = QuizRoom::query()
            ->whereHas('members', fn (Builder $query) => $query->where('users.id', $userId))
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->whereDoesntHave('attempts', fn (Builder $query) => $query->where('user_id', $userId)->where('status', 'completed'))
            ->count();

        return view('livewire.more', compact('unfinishedActiveRoomCount'));
    }
}
