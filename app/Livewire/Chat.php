<?php

namespace App\Livewire;

use App\Models\ChatConnection;
use App\Models\ChatContactNickname;
use App\Models\ChatGroup;
use App\Models\ChatMessage;
use App\Models\ChatReadPosition;
use App\Models\User;
use App\Notifications\ChatActivityNotification;
use App\Notifications\ChatMentionNotification;
use App\Support\ActiveUsers;
use App\Support\ChatConversationUuid;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Chat extends Component
{
    use WithFileUploads;

    public string $accountId = '';

    public string $message = '';

    public int $composerValidationVersion = 0;

    /** @var array<int, TemporaryUploadedFile> */
    public array $photos = [];

    public bool $showStickerPicker = false;

    public ?int $selectedConnection = null;

    public ?int $selectedGroup = null;

    public string $groupName = '';

    public array $selectedInviteIds = [];

    public string $contactSearch = '';

    public string $contactNickname = '';

    public ?int $inviteUserId = null;

    public string $notice = '';

    public string $activePanel = '';

    public bool $contactInfoOpen = false;

    public int $visibleMessageCount = 50;

    public int $olderMessageCount = 0;

    public ?int $openedAtUnreadMessageId = null;

    public bool $unreadMarkerVisible = true;

    public function togglePanel(string $panel): void
    {
        abort_unless(in_array($panel, ['connect', 'requests', 'create-group', 'groups'], true), 404);
        $this->activePanel = $this->activePanel === $panel ? '' : $panel;
    }

    public function mount(?string $type = null, ?string $id = null): void
    {
        if ($type === null && $id === null) {
            return;
        }

        abort_unless($type !== null && $id !== null && Str::isUuid($id), 404);
        if ($type === 'direct') {
            $connection = ChatConnection::query()
                ->where('status', 'accepted')
                ->where(fn ($query) => $query->where('user_one_id', Auth::id())->orWhere('user_two_id', Auth::id()))
                ->get()
                ->first(fn (ChatConnection $item) => hash_equals(ChatConversationUuid::from('direct', (int) $item->id), strtolower($id)));
            abort_unless($connection, 404);
            $this->selectedConnection = $connection->id;
            $this->prepareConversation($connection);

            return;
        }

        abort_unless($type === 'group', 404);
        $group = ChatGroup::query()
            ->whereHas('members', fn ($query) => $query->where('users.id', Auth::id()))
            ->get()
            ->first(fn (ChatGroup $item) => hash_equals(ChatConversationUuid::from('group', (int) $item->id), strtolower($id)));
        abort_unless($group, 404);
        $this->selectedGroup = $group->id;
        $this->prepareConversation($group);
    }

    public function connect(): void
    {
        $this->validate(['accountId' => ['required', 'string', 'regex:/^\d{13,}$/']]);
        $target = $this->findUserByAccountId(trim($this->accountId));
        if (! $target || $target->is($this->authenticatedUser())) {
            $this->addError('accountId', __('ui.chat_user_not_found'));

            return;
        }

        $me = (int) Auth::id();
        $first = min($me, (int) $target->id);
        $second = max($me, (int) $target->id);
        $connection = ChatConnection::firstOrCreate(
            ['user_one_id' => $first, 'user_two_id' => $second],
            ['requested_by' => $me, 'status' => 'pending'],
        );

        if ($connection->wasRecentlyCreated) {
            $target->notify(new ChatActivityNotification('connection_request', [
                'sender' => $this->authenticatedUser()->name,
                'connection_id' => $connection->id,
                'sender_id' => $me,
            ]));
        }

        if ($connection->status === 'accepted') {
            $this->redirectRoute('chat.conversation', ['type' => 'direct', 'id' => ChatConversationUuid::from('direct', $connection->id)], navigate: true);
            $this->notice = __('ui.chat_already_connected');
        } elseif ($connection->requested_by === $me) {
            $this->notice = __('ui.chat_request_sent');
        } else {
            $this->notice = __('ui.chat_request_received');
        }

        $this->reset('accountId');
        $this->activePanel = 'requests';
        $this->dispatch('app-toast', message: $this->notice);
    }

    public function respond(int $connectionId, bool $accept): void
    {
        $connection = ChatConnection::query()->whereKey($connectionId)
            ->where('status', 'pending')
            ->where(function ($query) {
                $query->where('user_one_id', Auth::id())->orWhere('user_two_id', Auth::id());
            })->firstOrFail();

        if ($connection->requested_by === Auth::id()) {
            abort(403);
        }

        if ($accept) {
            $connection->update(['status' => 'accepted']);
            User::query()->findOrFail($connection->requested_by)->notify(new ChatActivityNotification(
                'connection_accepted',
                ['actor' => $this->authenticatedUser()->name],
            ));
            $this->redirectRoute('chat.conversation', ['type' => 'direct', 'id' => ChatConversationUuid::from('direct', $connection->id)], navigate: true);
            $this->notice = __('ui.chat_connected');
        } else {
            $connection->delete();
            $this->notice = __('ui.chat_request_declined');
        }
        $this->markConnectionRequestNotificationsRead($connection->id);
        $this->dispatch('app-toast', message: $this->notice);
    }

    private function markConnectionRequestNotificationsRead(int $connectionId): void
    {
        $this->authenticatedUser()->unreadNotifications()
            ->where('data->type', 'chat_connection_request')
            ->where('data->connection_id', $connectionId)
            ->get()
            ->each->markAsRead();
    }

    public function open(int $connectionId): void
    {
        $this->authorizedConnection($connectionId);
        $this->redirectRoute('chat.conversation', ['type' => 'direct', 'id' => ChatConversationUuid::from('direct', $connectionId)], navigate: true);
    }

    public function createGroup(): void
    {
        $this->groupName = trim($this->groupName);
        $data = $this->validate([
            'groupName' => ['required', 'string', 'max:80'],
            'selectedInviteIds' => ['array', 'max:30'],
            'selectedInviteIds.*' => ['integer', 'distinct'],
        ]);

        $allowedIds = $this->connectedUsers()->modelKeys();
        $inviteIds = collect($data['selectedInviteIds'])->map(fn ($id) => (int) $id)->unique()->values();
        if ($inviteIds->diff($allowedIds)->isNotEmpty()) {
            $this->addError('selectedInviteIds', __('ui.chat_group_invite_connected_only'));

            return;
        }

        $group = DB::transaction(function () use ($data, $inviteIds) {
            $group = ChatGroup::create(['name' => $data['groupName'], 'creator_id' => Auth::id()]);
            $group->members()->attach(Auth::id(), ['role' => 'admin']);
            if ($inviteIds->isNotEmpty()) {
                $group->members()->attach($inviteIds->mapWithKeys(fn ($id) => [$id => ['role' => 'member']])->all());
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

    public function openContactInfo(): void
    {
        if ($this->selectedConnection) {
            $connection = $this->authorizedConnection($this->selectedConnection);
            $contact = $connection->otherUser((int) Auth::id());
            abort_unless($contact, 404);
            $this->contactNickname = ChatContactNickname::query()
                ->where('owner_id', Auth::id())
                ->where('contact_id', $contact->id)
                ->value('nickname') ?? '';
        } elseif ($this->selectedGroup) {
            $this->authorizedGroup($this->selectedGroup);
            $this->contactNickname = '';
        } else {
            abort(404);
        }

        $this->contactInfoOpen = true;
    }

    public function saveContactNickname(): void
    {
        abort_unless($this->selectedConnection !== null, 404);
        $connection = $this->authorizedConnection($this->selectedConnection);
        $contact = $connection->otherUser((int) Auth::id());
        abort_unless($contact, 404);

        $this->contactNickname = trim($this->contactNickname);
        $this->validate(['contactNickname' => ['nullable', 'string', 'max:50']]);

        if ($this->contactNickname === '') {
            ChatContactNickname::query()->where('owner_id', Auth::id())->where('contact_id', $contact->id)->delete();
            $this->dispatch('app-toast', message: __('ui.chat_nickname_cleared'));

            return;
        }

        ChatContactNickname::query()->updateOrCreate(
            ['owner_id' => Auth::id(), 'contact_id' => $contact->id],
            ['nickname' => $this->contactNickname],
        );
        $this->dispatch('app-toast', message: __('ui.chat_nickname_saved'));
    }

    public function clearContactNickname(): void
    {
        $this->contactNickname = '';
        $this->saveContactNickname();
    }

    public function closeContactInfo(): void
    {
        $this->contactInfoOpen = false;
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
        if ($member->pivot->role === 'admin' && $group->members()->wherePivot('role', 'admin')->count() <= 1) {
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

    public function close(): void
    {
        $this->reset('selectedConnection', 'selectedGroup', 'message', 'inviteUserId');
        $this->redirectRoute('chat', navigate: true);
    }

    public function loadOlderMessages(): void
    {
        if ($this->openedAtUnreadMessageId !== null) {
            $this->olderMessageCount = min($this->olderMessageCount + 50, 1000);

            return;
        }

        $this->visibleMessageCount = min($this->visibleMessageCount + 50, 1000);
    }

    public function loadNewerMessages(): void
    {
        $this->visibleMessageCount = min($this->visibleMessageCount + 50, 1000);
    }

    /** @param array<int, int|string> $messageIds */
    public function markMessagesRead(array $messageIds): void
    {
        if (! $this->selectedConnection && ! $this->selectedGroup) {
            return;
        }

        $conversation = $this->selectedConnection
            ? $this->authorizedConnection($this->selectedConnection)
            : $this->authorizedGroup((int) $this->selectedGroup);
        $ids = collect($messageIds)->take(100)->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($id) => (int) $id)->unique()->values();
        if ($ids->isEmpty()) {
            return;
        }

        $lastVisibleIncomingId = $conversation->messages()
            ->whereIn('id', $ids)
            ->where('sender_id', '!=', Auth::id())
            ->max('id');
        if (! $lastVisibleIncomingId) {
            return;
        }

        $identity = ['user_id' => Auth::id()];
        $identity[$this->selectedConnection ? 'connection_id' : 'group_id'] = $conversation->id;
        $position = ChatReadPosition::query()->firstOrNew($identity);
        if ((int) ($position->last_read_message_id ?? 0) < (int) $lastVisibleIncomingId) {
            $position->last_read_message_id = $lastVisibleIncomingId;
            $position->save();
        }

        if ($this->openedAtUnreadMessageId !== null && $lastVisibleIncomingId >= $this->openedAtUnreadMessageId) {
            $this->unreadMarkerVisible = false;
        }
    }

    private function prepareConversation(ChatConnection|ChatGroup $conversation): void
    {
        $this->purgeExpiredMessages($conversation);
        $identity = ['user_id' => Auth::id()];
        $identity[$conversation instanceof ChatConnection ? 'connection_id' : 'group_id'] = $conversation->id;
        $latestMessageId = (int) ($conversation->messages()->max('id') ?? 0);
        $position = ChatReadPosition::query()->firstOrNew($identity);
        if ($latestMessageId > (int) ($position->last_read_message_id ?? 0)) {
            $position->last_read_message_id = $latestMessageId;
            $position->save();
        }
        $this->openedAtUnreadMessageId = null;
        $this->unreadMarkerVisible = false;
        $this->olderMessageCount = 0;
        $this->visibleMessageCount = 50;
    }

    public function updateRetentionDays(int $days): void
    {
        abort_unless(in_array($days, [1, 3, 5, 7, 15, 30], true), 422);
        if ($this->selectedConnection) {
            $conversation = $this->authorizedConnection($this->selectedConnection);
        } else {
            $conversation = $this->authorizedGroup((int) $this->selectedGroup, admin: true);
        }
        $conversation->update(['retention_days' => $days]);
        $this->dispatch('app-toast', message: __('ui.chat_retention_updated'));
    }

    private function purgeExpiredMessages(ChatConnection|ChatGroup $conversation): void
    {
        $cutoff = now()->subDays((int) ($conversation->retention_days ?: 30));
        $conversation->messages()->where('created_at', '<=', $cutoff)->get()->each(function (ChatMessage $message) {
            $message->deleteAttachmentFile();
            $message->delete();
        });
    }

    public function disconnect(int $connectionId): void
    {
        $connection = $this->authorizedConnection($connectionId);
        $contactId = (int) $connection->otherUser((int) Auth::id())->id;
        DB::transaction(function () use ($connection, $contactId) {
            ChatMessage::where('connection_id', $connection->id)->get()->each(fn (ChatMessage $message) => $message->deleteAttachmentFile());
            ChatMessage::where('connection_id', $connection->id)->delete();
            ChatContactNickname::query()->where(function ($query) use ($contactId) {
                $query->where('owner_id', Auth::id())->where('contact_id', $contactId);
            })->orWhere(function ($query) use ($contactId) {
                $query->where('owner_id', $contactId)->where('contact_id', Auth::id());
            })->delete();
            $connection->delete();
        });
        $this->reset('selectedConnection', 'message');
        $this->notice = __('ui.chat_disconnected');
        $this->dispatch('app-toast', message: $this->notice);
        $this->redirectRoute('chat', navigate: true);
    }

    public function send(): void
    {
        $this->composerValidationVersion++;
        $this->message = trim($this->message);
        $this->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'photos' => ['array', 'max:20'],
            'photos.*' => ['image', 'mimes:webp', 'max:5120'],
        ]);
        if ($this->message === '' && $this->photos === []) {
            throw ValidationException::withMessages(['message' => __('ui.chat_message_or_photo_required')]);
        }
        if (! $this->selectedConnection && ! $this->selectedGroup) {
            throw ValidationException::withMessages(['message' => __('ui.chat_choose_first')]);
        }

        if ($this->selectedConnection) {
            $conversation = $this->authorizedConnection($this->selectedConnection);
        } else {
            $conversation = $this->authorizedGroup($this->selectedGroup);
        }

        $body = $this->message;
        if ($this->photos !== []) {
            $paths = [];
            $dimensions = [];
            foreach ($this->photos as $photo) {
                $extension = strtolower($photo->extension() ?: '');
                abort_unless($extension === 'webp', 422);
                $imageSize = @getimagesize($photo->getRealPath());
                abort_unless(is_array($imageSize) && $imageSize[0] > 0 && $imageSize[1] > 0, 422);
                $path = 'chat-attachments/'.Str::uuid().'.webp';
                $storedPath = $photo->storeAs('chat-attachments', basename($path), 'local');
                abort_unless($storedPath !== false, 500);
                $paths[] = $storedPath;
                $dimensions[] = ['width' => $imageSize[0], 'height' => $imageSize[1]];
            }
            $body = json_encode([
                '__finwise_attachment' => 'images',
                'items' => $paths,
                'dimensions' => $dimensions,
                'caption' => $this->message,
            ], JSON_THROW_ON_ERROR);
        }

        $data = [
            'sender_id' => Auth::id(),
            'body' => $body,
        ];
        if ($this->selectedConnection) {
            $data['connection_id'] = $this->selectedConnection;
        } else {
            $data['group_id'] = $this->selectedGroup;
        }
        ChatMessage::create($data);
        $this->notifyMentionedUsers($this->message, $conversation);
        $this->reset('message', 'photos');
        $this->dispatch('chat-photos-sent');
    }

    public function clearComposerValidation(int $version): void
    {
        if ($version !== $this->composerValidationVersion) {
            return;
        }

        $this->resetValidation(['message', 'photos', 'photos.*']);
    }

    private function notifyMentionedUsers(string $message, ChatConnection|ChatGroup $conversation): void
    {
        $isGroup = $conversation instanceof ChatGroup;
        $mentionsEveryone = $isGroup && preg_match('/(?<![\pL\pN_])@all(?![\pL\pN_])/u', $message) === 1;
        if ($mentionsEveryone) {
            $recipients = $conversation->members;
        } elseif ($isGroup) {
            $recipients = $conversation->members->filter(fn (User $member) => preg_match(
                '/(?<![\pL\pN_])@'.preg_quote($member->name, '/').'(?![\pL\pN_])/u',
                $message,
            ) === 1);
        } else {
            $person = $conversation->otherUser((int) Auth::id());
            $recipients = $person && preg_match(
                '/(?<![\pL\pN_])@'.preg_quote($person->name, '/').'(?![\pL\pN_])/u',
                $message,
            ) === 1 ? collect([$person]) : collect();
        }

        $sender = $this->authenticatedUser();
        $conversationName = $conversation instanceof ChatGroup ? $conversation->name : __('ui.chat');
        $recipients->reject(fn (User $recipient) => $recipient->is($sender))
            ->unique('id')
            ->each(fn (User $recipient) => $recipient->notify(new ChatMentionNotification([
                'sender' => $sender->name,
                'conversation' => $conversationName,
            ])));
    }

    public function toggleStickerPicker(): void
    {
        $this->showStickerPicker = ! $this->showStickerPicker;
    }

    public function sendSticker(string $sticker): void
    {
        abort_unless(in_array($sticker, ChatMessage::STICKERS, true), 422);
        if (! $this->selectedConnection && ! $this->selectedGroup) {
            throw ValidationException::withMessages(['message' => __('ui.chat_choose_first')]);
        }

        $data = ['sender_id' => Auth::id(), 'body' => ChatMessage::STICKER_PREFIX.$sticker];
        if ($this->selectedConnection) {
            $this->authorizedConnection($this->selectedConnection);
            $data['connection_id'] = $this->selectedConnection;
        } else {
            $this->authorizedGroup((int) $this->selectedGroup);
            $data['group_id'] = $this->selectedGroup;
        }

        ChatMessage::create($data);
        $this->showStickerPicker = false;
    }

    private function authorizedConnection(int $id): ChatConnection
    {
        return ChatConnection::query()->whereKey($id)->where('status', 'accepted')
            ->where(function ($query) {
                $query->where('user_one_id', Auth::id())->orWhere('user_two_id', Auth::id());
            })->firstOrFail();
    }

    private function authorizedGroup(int $id, bool $admin = false): ChatGroup
    {
        $group = ChatGroup::query()->whereKey($id)
            ->whereHas('members', fn ($query) => $query->where('users.id', Auth::id()))
            ->with('members')
            ->firstOrFail();

        if ($admin && $group->members->firstWhere('id', Auth::id())?->pivot->role !== 'admin') {
            abort(403);
        }

        return $group;
    }

    private function connectedUsers()
    {
        return ChatConnection::query()
            ->where('status', 'accepted')
            ->where(fn ($query) => $query->where('user_one_id', Auth::id())->orWhere('user_two_id', Auth::id()))
            ->with(['userOne', 'userTwo'])
            ->get()
            ->map(fn (ChatConnection $connection) => $connection->otherUser((int) Auth::id()))
            ->filter()
            ->unique('id')
            ->values();
    }

    private function findUserByAccountId(string $accountId): ?User
    {
        if (! preg_match('/^(\d{12})(\d+)$/', $accountId, $matches)) {
            return null;
        }

        try {
            $second = Carbon::createFromFormat('!siHdmy', $matches[1]);
        } catch (\Throwable) {
            return null;
        }
        if (! $second) {
            return null;
        }

        $sequence = (int) $matches[2];
        if ($sequence < 1) {
            return null;
        }

        return User::query()->where('created_at', '>=', $second)
            ->where('created_at', '<', $second->copy()->addSecond())
            ->orderBy('id')->skip($sequence - 1)->first();
    }

    public function render()
    {
        $me = (int) Auth::id();
        $connections = ChatConnection::query()->where('status', 'accepted')
            ->where(fn ($query) => $query->where('user_one_id', $me)->orWhere('user_two_id', $me))
            ->with(['userOne', 'userTwo', 'latestMessage.sender'])->withMax('messages', 'id')
            ->orderByDesc('messages_max_id')->get();
        $onlineIds = ActiveUsers::ids();
        $connections->each(function (ChatConnection $item) use ($me, $onlineIds): void {
            $person = $item->otherUser($me);
            $person?->setAttribute('is_online', $onlineIds->contains((int) $person->id));
        });
        $pending = ChatConnection::query()->where('status', 'pending')
            ->where('requested_by', '!=', $me)
            ->where(fn ($query) => $query->where('user_one_id', $me)->orWhere('user_two_id', $me))
            ->with(['userOne', 'userTwo'])->latest()->get();
        $outgoing = ChatConnection::query()->where('status', 'pending')->where('requested_by', $me)
            ->where(fn ($query) => $query->where('user_one_id', $me)->orWhere('user_two_id', $me))
            ->with(['userOne', 'userTwo'])->latest()->get();

        $groups = ChatGroup::query()->whereHas('members', fn ($query) => $query->where('users.id', $me))
            ->withCount('members')->with(['latestMessage.sender'])->withMax('messages', 'id')
            ->orderByDesc('messages_max_id')->get();

        if (! $this->selectedConnection && ! $this->selectedGroup) {
            $connectionUnreadCounts = DB::table('chat_messages as messages')
                ->leftJoin('chat_read_positions as positions', function ($join) use ($me) {
                    $join->on('positions.connection_id', '=', 'messages.connection_id')
                        ->where('positions.user_id', '=', $me);
                })
                ->whereIn('messages.connection_id', $connections->modelKeys())
                ->where('messages.sender_id', '!=', $me)
                ->whereRaw('messages.id > COALESCE(positions.last_read_message_id, 0)')
                ->selectRaw('messages.connection_id as conversation_id, COUNT(*) as unread_count')
                ->groupBy('messages.connection_id')->pluck('unread_count', 'conversation_id');
            $groupUnreadCounts = DB::table('chat_messages as messages')
                ->leftJoin('chat_read_positions as positions', function ($join) use ($me) {
                    $join->on('positions.group_id', '=', 'messages.group_id')
                        ->where('positions.user_id', '=', $me);
                })
                ->whereIn('messages.group_id', $groups->modelKeys())
                ->where('messages.sender_id', '!=', $me)
                ->whereRaw('messages.id > COALESCE(positions.last_read_message_id, 0)')
                ->selectRaw('messages.group_id as conversation_id, COUNT(*) as unread_count')
                ->groupBy('messages.group_id')->pluck('unread_count', 'conversation_id');

            $connections->each(fn (ChatConnection $item) => $item->setAttribute('unread_count', (int) ($connectionUnreadCounts[$item->id] ?? 0)));
            $groups->each(fn (ChatGroup $item) => $item->setAttribute('unread_count', (int) ($groupUnreadCounts[$item->id] ?? 0)));
        }

        $connection = $this->selectedConnection
            ? $connections->firstWhere('id', $this->selectedConnection)
            : null;
        $group = $this->selectedGroup ? $groups->firstWhere('id', $this->selectedGroup) : null;
        $group?->load('members');
        $messageQuery = $connection?->messages() ?? $group?->messages();
        $totalMessageCount = $messageQuery?->count() ?? 0;
        $unreadMessageId = null;
        $hasOlderMessages = false;
        $hasNewerMessages = false;
        if ($messageQuery && $this->openedAtUnreadMessageId !== null) {
            $anchorExists = (clone $messageQuery)->whereKey($this->openedAtUnreadMessageId)
                ->where('sender_id', '!=', $me)->exists();
            if ($anchorExists) {
                $unreadMessageId = $this->unreadMarkerVisible ? $this->openedAtUnreadMessageId : null;
                $olderQuery = (clone $messageQuery)->where('id', '<', $this->openedAtUnreadMessageId);
                $olderTotal = (clone $olderQuery)->count();
                $olderMessages = $this->olderMessageCount > 0
                    ? $olderQuery->with('sender')->orderByDesc('id')->limit($this->olderMessageCount)->get()->reverse()->values()
                    : collect();
                $unreadMessages = (clone $messageQuery)->where('id', '>=', $this->openedAtUnreadMessageId)
                    ->with('sender')->orderBy('id')->limit($this->visibleMessageCount)->get();
                $latestMessages = (clone $messageQuery)->with('sender')->orderByDesc('id')->limit(50)->get()->reverse()->values();
                $messages = $olderMessages->concat($unreadMessages)->concat($latestMessages)->unique('id')->sortBy('id')->values();
                $hasOlderMessages = $this->olderMessageCount < $olderTotal;
                $lastLoadedAfterUnreadId = $unreadMessages->last()?->id ?? $this->openedAtUnreadMessageId;
                $hasNewerMessages = (clone $messageQuery)->where('id', '>', $lastLoadedAfterUnreadId)
                    ->whereNotIn('id', $latestMessages->pluck('id'))->exists();
            } else {
                $this->openedAtUnreadMessageId = null;
            }
        }

        if ($messageQuery && $this->openedAtUnreadMessageId === null) {
            $messages = (clone $messageQuery)->with('sender')->orderByDesc('id')->limit($this->visibleMessageCount)->get()->reverse()->values();
            $hasOlderMessages = $messages->count() < $totalMessageCount;
        }
        $messages ??= collect();
        $chatDisplayTimezone = config('app.display_timezone', 'Asia/Jakarta');
        $chatToday = now($chatDisplayTimezone)->toDateString();
        $chatYesterday = now($chatDisplayTimezone)->subDay()->toDateString();
        $previousMessageDate = null;
        $chatDateSeparators = [];
        foreach ($messages as $chatMessage) {
            $messageDateTime = $chatMessage->created_at->copy()->timezone($chatDisplayTimezone)->locale(app()->getLocale());
            $messageDate = $messageDateTime->toDateString();
            if ($messageDate === $previousMessageDate) {
                continue;
            }

            $chatDateSeparators[$chatMessage->id] = [
                'date' => $messageDate,
                'label' => match ($messageDate) {
                    $chatToday => __('ui.today'),
                    $chatYesterday => __('ui.yesterday'),
                    default => $messageDateTime->translatedFormat('j F Y'),
                },
                'sticky' => $messageDate !== $chatToday,
            ];
            $previousMessageDate = $messageDate;
        }
        $connectedUsers = $this->connectedUsers();
        $contactNicknames = ChatContactNickname::query()
            ->where('owner_id', $me)
            ->whereIn('contact_id', $connectedUsers->modelKeys())
            ->pluck('nickname', 'contact_id');
        $connectedUsers->each(function (User $user) use ($onlineIds, $contactNicknames): void {
            $user->setAttribute('is_online', $onlineIds->contains((int) $user->id));
            $user->setAttribute('display_name', $contactNicknames->get($user->id) ?: $user->name);
        });
        $connections->each(function (ChatConnection $item) use ($me, $contactNicknames): void {
            $person = $item->otherUser($me);
            if ($person) {
                $person->setAttribute('display_name', $contactNicknames->get($person->id) ?: $person->name);
            }
            $item->latestMessage?->sender?->setAttribute(
                'display_name',
                $item->latestMessage->sender_id === $me
                    ? $item->latestMessage->sender->name
                    : ($contactNicknames->get($item->latestMessage->sender_id) ?: $item->latestMessage->sender->name),
            );
        });
        $groups->each(function (ChatGroup $chatGroup) use ($contactNicknames): void {
            $chatGroup->latestMessage?->sender?->setAttribute(
                'display_name',
                $chatGroup->latestMessage->sender_id === Auth::id()
                    ? $chatGroup->latestMessage->sender->name
                    : ($contactNicknames->get($chatGroup->latestMessage->sender_id) ?: $chatGroup->latestMessage->sender->name),
            );
        });
        if ($group) {
            $group->members->each(fn (User $member) => $member->setAttribute(
                'display_name',
                $member->id === $me ? $member->name : ($contactNicknames->get($member->id) ?: $member->name),
            ));
        }
        $messages->each(fn (ChatMessage $chatMessage) => $chatMessage->sender?->setAttribute(
            'display_name',
            $chatMessage->sender_id === $me
                ? $chatMessage->sender->name
                : ($contactNicknames->get($chatMessage->sender_id) ?: $chatMessage->sender->name),
        ));
        $filteredConnectedUsers = trim($this->contactSearch) === ''
            ? $connectedUsers
            : $connectedUsers->filter(fn (User $user) => mb_stripos($user->display_name, trim($this->contactSearch)) !== false || mb_stripos($user->name, trim($this->contactSearch)) !== false)->values();
        $filteredGroups = trim($this->contactSearch) === ''
            ? $groups
            : $groups->filter(fn (ChatGroup $chatGroup) => mb_stripos($chatGroup->name, trim($this->contactSearch)) !== false)->values();
        $conversationItems = collect();
        foreach ($filteredGroups as $chatGroup) {
            $conversationItems->push([
                'type' => 'group',
                'conversation' => $chatGroup,
                'person' => null,
                'latest_message_id' => (int) ($chatGroup->messages_max_id ?? 0),
            ]);
        }
        foreach ($connections as $chatConnection) {
            $person = $chatConnection->otherUser($me);
            if ($person && $filteredConnectedUsers->contains('id', $person->id)) {
                $conversationItems->push([
                    'type' => 'direct',
                    'conversation' => $chatConnection,
                    'person' => $person,
                    'latest_message_id' => (int) ($chatConnection->messages_max_id ?? 0),
                ]);
            }
        }
        $conversationItems = $conversationItems->sortByDesc('latest_message_id')->values();
        $inviteableUsers = $group
            ? $connectedUsers->reject(fn (User $user) => $group->members->contains('id', $user->id))->values()
            : collect();
        $mentionOptions = collect();
        if ($group) {
            $mentionOptions->push(['label' => __('ui.chat_mention_all'), 'token' => '@all', 'search' => 'all']);
            $group->members->where('id', '!=', $me)->each(fn (User $member) => $mentionOptions->push([
                'label' => $member->display_name,
                'token' => '@'.$member->name,
                'search' => $member->display_name.' '.$member->name,
            ]));
        } elseif ($connection && ($person = $connection->otherUser($me))) {
            $mentionOptions->push(['label' => $person->display_name, 'token' => '@'.$person->name, 'search' => $person->display_name.' '.$person->name]);
        }

        $view = $connection || $group ? 'livewire.chat-conversation' : 'livewire.chat';

        return view($view, compact('connections', 'pending', 'outgoing', 'connection', 'group', 'groups', 'messages', 'totalMessageCount', 'unreadMessageId', 'hasOlderMessages', 'hasNewerMessages', 'chatDateSeparators', 'connectedUsers', 'filteredConnectedUsers', 'filteredGroups', 'conversationItems', 'inviteableUsers', 'mentionOptions'));
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
