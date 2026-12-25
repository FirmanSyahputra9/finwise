<?php

namespace App\Livewire\Concerns\Chat;

use App\Services\ChatGroupService;
use App\Support\Chat\ChatConversationUuid;
use Illuminate\Support\Facades\Auth;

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

        $group = app(ChatGroupService::class)->create($this->authenticatedUser(), $data['groupName'], $inviteIds);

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
        $data = $this->validate(['inviteUserId' => ['required', 'integer']]);
        $userId = (int) $data['inviteUserId'];
        app(ChatGroupService::class)->invite($this->authenticatedUser(), $groupId, $userId);
        $this->reset('inviteUserId');
        $this->dispatch('app-toast', message: __('ui.chat_group_invited'));
    }

    public function removeGroupMember(int $groupId, int $userId): void
    {
        if (! app(ChatGroupService::class)->removeMember($this->authenticatedUser(), $groupId, $userId)) {
            $this->addError('groupMembers', __('ui.chat_group_last_admin'));

            return;
        }
        if ($userId === (int) Auth::id()) {
            $this->redirectRoute('chat', navigate: true);
        }
    }

    public function deleteGroup(int $groupId): void
    {
        app(ChatGroupService::class)->delete($this->authenticatedUser(), $groupId);
        if ($this->selectedGroup === $groupId) {
            $this->redirectRoute('chat', navigate: true);
        }
        $this->dispatch('app-toast', message: __('ui.chat_group_deleted'));
    }
}
