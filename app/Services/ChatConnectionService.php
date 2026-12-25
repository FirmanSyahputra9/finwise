<?php

namespace App\Services;

use App\Models\ChatConnection;
use App\Models\ChatContactNickname;
use App\Models\User;
use App\Notifications\ChatActivityNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ChatConnectionService
{
    /** @return list<array{id: int, status: string, direction: string, requested_by: int, user: array{id: int, profile_id: string, name: string, nickname: string|null, profile_photo_url: string|null}}> */
    public function list(User $user, ?string $status = null): array
    {
        $connections = ChatConnection::query()
            ->where(fn ($query) => $query->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id))
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->with(['userOne', 'userTwo'])
            ->latest('id')
            ->get();
        $contactIds = $connections->map(fn (ChatConnection $connection) => $connection->otherUser($user->id)?->id)->filter()->all();
        $nicknames = ChatContactNickname::query()->where('owner_id', $user->id)->whereIn('contact_id', $contactIds)
            ->pluck('nickname', 'contact_id');

        return array_values($connections->map(function (ChatConnection $connection) use ($user, $nicknames): array {
            $other = $connection->otherUser($user->id);
            abort_unless($other !== null, 404);

            return [
                'id' => (int) $connection->id,
                'status' => $connection->status,
                'direction' => $connection->requested_by === $user->id ? 'outgoing' : 'incoming',
                'requested_by' => $connection->requested_by,
                'user' => [
                    'id' => $other->id,
                    'profile_id' => $other->profileId(),
                    'name' => $other->name,
                    'nickname' => $connection->status === 'accepted' ? $nicknames->get($other->id) : null,
                    'profile_photo_url' => $other->profile_photo_path
                        ? route('profile.photo.show', ['path' => $other->profile_photo_path])
                        : null,
                ],
            ];
        })->all());
    }

    public function setNickname(User $owner, int $connectionId, string $nickname): ?string
    {
        $connection = ChatConnection::query()->whereKey($connectionId)->where('status', 'accepted')
            ->where(fn ($query) => $query->where('user_one_id', $owner->id)->orWhere('user_two_id', $owner->id))
            ->firstOrFail();
        $contact = $connection->otherUser($owner->id);
        abort_unless($contact !== null, 404);
        $nickname = trim($nickname);

        if ($nickname === '') {
            ChatContactNickname::query()->where('owner_id', $owner->id)->where('contact_id', $contact->id)->delete();

            return null;
        }

        ChatContactNickname::query()->updateOrCreate(
            ['owner_id' => $owner->id, 'contact_id' => $contact->id],
            ['nickname' => $nickname],
        );

        return $nickname;
    }

    public function clearNickname(User $owner, int $connectionId): void
    {
        $this->setNickname($owner, $connectionId, '');
    }

    /** @return array{connection: ChatConnection, created: bool} */
    public function requestByProfileId(User $sender, string $profileId): array
    {
        $target = $this->findUserByProfileId($profileId);
        abort_unless($target && ! $target->is($sender), 404);

        return $this->request($sender, $target);
    }

    /** @return array{connection: ChatConnection, created: bool} */
    public function request(User $sender, User $target): array
    {
        abort_unless(! $target->is($sender), 404);

        $first = min($sender->id, $target->id);
        $second = max($sender->id, $target->id);
        $connection = ChatConnection::query()->firstOrCreate(
            ['user_one_id' => $first, 'user_two_id' => $second],
            ['requested_by' => $sender->id, 'status' => 'pending'],
        );
        if ($connection->wasRecentlyCreated) {
            $target->notify(new ChatActivityNotification('connection_request', [
                'sender' => $sender->name,
                'connection_id' => $connection->id,
                'sender_id' => $sender->id,
            ]));
        }

        return ['connection' => $connection, 'created' => $connection->wasRecentlyCreated];
    }

    public function respond(User $actor, int $connectionId, bool $accept): ChatConnection
    {
        return DB::transaction(function () use ($actor, $connectionId, $accept): ChatConnection {
            $connection = ChatConnection::query()->whereKey($connectionId)
                ->where('status', 'pending')
                ->where(fn ($query) => $query->where('user_one_id', $actor->id)->orWhere('user_two_id', $actor->id))
                ->lockForUpdate()->firstOrFail();
            abort_if($connection->requested_by === $actor->id, 403);

            if ($accept) {
                $connection->update(['status' => 'accepted']);
                User::query()->findOrFail($connection->requested_by)->notify(new ChatActivityNotification(
                    'connection_accepted',
                    ['actor' => $actor->name],
                ));
            } else {
                $connection->delete();
            }

            $actor->unreadNotifications()->where('data->type', 'chat_connection_request')
                ->where('data->connection_id', $connection->id)->get()->each->markAsRead();

            return $connection;
        });
    }

    private function findUserByProfileId(string $profileId): ?User
    {
        if (! preg_match('/^(\d{12})(\d+)$/', $profileId, $matches)) {
            return null;
        }
        try {
            $second = Carbon::createFromFormat('!siHdmy', $matches[1]);
        } catch (\Throwable) {
            return null;
        }
        if (! $second || (int) $matches[2] < 1) {
            return null;
        }

        return User::query()->where('created_at', '>=', $second)
            ->where('created_at', '<', $second->copy()->addSecond())
            ->orderBy('id')->skip((int) $matches[2] - 1)->first();
    }
}
