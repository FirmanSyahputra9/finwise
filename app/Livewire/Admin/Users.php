<?php

namespace App\Livewire\Admin;

use App\Models\ChatConnection;
use App\Models\ChatGroup;
use App\Models\ChatMessage;
use App\Models\User;
use App\Support\ActiveUsers;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Users extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $editingUserId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public bool $creating = false;

    public function mount(): void
    {
        $this->authorizeAdmin();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorizeAdmin();
        $this->cancelEdit();
        $this->creating = true;
    }

    public function edit(int $userId): void
    {
        $this->authorizeAdmin();
        $user = User::query()->findOrFail($userId);
        $this->cancelEdit();
        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
    }

    public function save(): void
    {
        $this->authorizeAdmin();
        $user = $this->editingUserId ? User::query()->findOrFail($this->editingUserId) : null;

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'same:passwordConfirmation'],
            'passwordConfirmation' => ['required_with:password', 'string'],
        ]);

        $password = $data['password'] ?: null;
        unset($data['password'], $data['passwordConfirmation']);

        if ($user) {
            $previousEmail = $user->email;
            $emailChanged = $previousEmail !== $data['email'];
            $user->fill($data);
            if ($emailChanged) {
                $user->email_verified_at = null;
            }
            if ($password) {
                $user->password = $password;
            }
            $user->save();
            if ($emailChanged) {
                DB::table('password_reset_tokens')->whereIn('email', [$previousEmail, $user->email])->delete();
            }
            $message = __('ui.admin_user_saved');
        } else {
            $user = User::query()->create([...$data, 'password' => $password]);
            $message = __('ui.admin_user_created');
        }

        $this->cancelEdit();
        session()->flash('status', $message);
    }

    public function delete(int $userId): void
    {
        $this->authorizeAdmin();
        abort_if($userId === 1, 403);
        $user = User::query()->findOrFail($userId);

        $connections = ChatConnection::query()
            ->where(fn ($query) => $query->where('user_one_id', $userId)->orWhere('user_two_id', $userId))
            ->get();
        $groupIds = ChatGroup::query()
            ->where('creator_id', $userId)
            ->orWhereHas('members', fn ($query) => $query->whereKey($userId))
            ->pluck('id');
        $messages = ChatMessage::query()
            ->whereIn('connection_id', $connections->pluck('id'))
            ->orWhereIn('group_id', $groupIds)
            ->get();

        DB::transaction(function () use ($user, $userId): void {
            DB::table('sessions')->where('user_id', $userId)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->notifications()->withTrashed()->forceDelete();
            $user->delete();
        });

        $messages->each(fn (ChatMessage $message) => $message->deleteAttachmentFile());
        $this->deleteOwnedProfilePhoto($user->profile_photo_path);
        $this->cancelEdit();
        $this->resetPage();
        session()->flash('status', __('ui.admin_user_deleted'));
    }

    public function toggleEmailVerification(int $userId): void
    {
        $this->authorizeAdmin();
        $user = User::query()->findOrFail($userId);
        $user->email_verified_at = $user->email_verified_at ? null : Carbon::instance(now());
        $user->save();

        session()->flash('status', $user->email_verified_at ? __('ui.admin_user_marked_verified') : __('ui.admin_user_marked_unverified'));
    }

    public function endOtherSessions(): void
    {
        $this->authorizeAdmin();
        $count = ActiveUsers::endOtherSessions(session()->getId());
        session()->flash('status', __('ui.admin_sessions_ended', ['count' => $count]));
    }

    public function cancelEdit(): void
    {
        $this->reset('editingUserId', 'name', 'email', 'password', 'passwordConfirmation');
        $this->creating = false;
        $this->resetValidation();
    }

    public function render(): View
    {
        $this->authorizeAdmin();
        $users = User::query()
            ->where('id', '<>', 1)
            ->when(trim($this->search) !== '', fn ($query) => $query->where(function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where('name', 'like', $term)->orWhere('email', 'like', $term);
            }))
            ->orderByDesc('id')
            ->paginate(15);

        $onlineIds = ActiveUsers::ids();
        $users->getCollection()->each(fn (User $user) => $user->setAttribute('is_online', $onlineIds->contains((int) $user->id)));
        $onlineUsers = User::query()->whereIn('id', $onlineIds)->orderBy('name')->get(['id', 'name', 'email']);
        $sessionControlAvailable = ActiveUsers::usesDatabaseSessions();

        return view('livewire.admin.users', compact('users', 'onlineUsers', 'sessionControlAvailable'));
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::id() === 1, 403);
    }

    private function deleteOwnedProfilePhoto(?string $path): void
    {
        if ($path && preg_match('#^profile-photos/(?:[^/]+|\d+/[^/]+)\.webp$#', $path)) {
            Storage::disk('public')->delete($path);
            $legacyPath = public_path($path);
            if (is_file($legacyPath)) {
                @unlink($legacyPath);
            }
        }
    }
}
