<?php

namespace App\Livewire\Concerns\Chat;

use App\Models\ChatGroup;
use App\Models\ChatMessage;
use App\Models\User;
use App\Notifications\ChatActivityNotification;
use App\Support\Chat\ChatConversationUuid;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait ManagesChatGroups
{
    public function createGroup(): void
    {
        $this->groupName = trim($this->groupName);
        $data = $this->validate([
            'groupName' => ['required', 'string', 'max:80'],
            'selectedInviteIds' => ['array', 'max:30'],
            'selectedInviteIds.*' => ['integer', 'distinct'],
        ]);

        $allowedIds = $this->connectedUsers()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $inviteIds = array_values(array_unique(array_map(static fn (mixed $id): int => (int) $id, $data['selectedInviteIds'] ?? [])));
        if (array_diff($inviteIds, $allowedIds) !== []) {
            $this->addError('selectedInviteIds', __('ui.chat_group_invite_connected_only'));

            return;
        }

        $group = DB::transaction(function () use ($data, $inviteIds) {
            $group = ChatGroup::create(['name' => $data['groupName'], 'creator_id' => Auth::id()]);
            $group->members()->attach(Auth::id(), ['role' => 'admin']);
            if ($inviteIds !== []) {
                $group->members()->attach(collect($inviteIds)->mapWithKeys(fn (int $id): array => [$id => ['role' => 'member']])->all());
            }

            return $group;
        });

        User::query()->whereKey($inviteIds)->get()->each(fn (User $member) => $member->notify(new ChatActivityNotification(
            'group_added',
            ['actor' => $this->authenticatedUser()->name, 'group' => $group->name],
        )));

        $this->selectedGroup = $group->id;
        $this->selectedConnection = null;
        $this->openedAtUnreadMessageId = null;
        $this->unreadMarkerVisible = true;
        $this->olderMessageCount = 0;
        $this->visibleMessageCount = 50;
        $this->reset('groupName', 'selectedInviteIds');
        $this->dispatch('app-toast', message: __('ui.chat_group_created'));
        $this->redirectRoute('chat.conversation', ['type' => 'group', 'id' => ChatConversationUuid::from('group', $group->id)], navigate: true);
    }

    public function toggleInviteContact(int $userId): void
    {
        abort_unless($this->connectedUsers()->contains('id', $userId), 403);
        $selected = collect($this->selectedInviteIds)->map(fn ($id) => (int) $id)->all();
        $this->selectedInviteIds = in_array($userId, $selected, true)
            ? array_values(array_diff($selected, [$userId]))
            : [...$selected, $userId];
    }

    public function clearInviteContacts(): void
    {
        $this->selectedInviteIds = [];
    }

    public function openGroup(int $groupId): void
    {
        $this->authorizedGroup($groupId);
        $this->redirectRoute('chat.conversation', ['type' => 'group', 'id' => ChatConversationUuid::from('group', $groupId)], navigate: true);
    }

    public function inviteToGroup(int $groupId): void
    {
        $group = $this->authorizedGroup($groupId, admin: true);
        $data = $this->validate(['inviteUserId' => ['required', 'integer']]);
        $userId = (int) $data['inviteUserId'];
        abort_unless($this->connectedUsers()->contains('id', $userId), 403);
        abort_if($group->members()->whereKey($userId)->exists(), 409);
        $group->members()->attach($userId, ['role' => 'member']);
        User::query()->findOrFail($userId)->notify(new ChatActivityNotification(
            'group_added',
            ['actor' => $this->authenticatedUser()->name, 'group' => $group->name],
        ));
        $this->reset('inviteUserId');
        $this->dispatch('app-toast', message: __('ui.chat_group_invited'));
    }

    public function removeGroupMember(int $groupId, int $userId): void
    {
        $group = $this->authorizedGroup($groupId, admin: true);
        $member = $group->members()->whereKey($userId)->firstOrFail();
        if ($member->pivot->getAttribute('role') === 'admin' && $group->members()->wherePivot('role', 'admin')->count() <= 1) {
            $this->addError('groupMembers', __('ui.chat_group_last_admin'));

            return;
        }
        $member->notify(new ChatActivityNotification(
            'group_removed',
            ['actor' => $this->authenticatedUser()->name, 'group' => $group->name],
        ));
        $group->members()->detach($userId);
        if ($userId === (int) Auth::id()) {
            $this->redirectRoute('chat', navigate: true);
        }
    }

    public function deleteGroup(int $groupId): void
    {
        $group = $this->authorizedGroup($groupId, admin: true);
        ChatMessage::query()->where('group_id', $group->id)->get()->each(fn (ChatMessage $message) => $message->deleteAttachmentFile());
        $group->delete();
        if ($this->selectedGroup === $groupId) {
            $this->redirectRoute('chat', navigate: true);
        }
        $this->dispatch('app-toast', message: __('ui.chat_group_deleted'));
    }
}
