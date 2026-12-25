<?php

namespace App\Services;

use App\Models\ChatConnection;
use App\Models\ChatGroup;
use App\Models\ChatMessage;
use App\Models\User;
use App\Notifications\ChatActivityNotification;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;

class ChatGroupService
{
    /** @return list<array{id: int, name: string, retention_days: int, role: string, members: list<array{id: int, profile_id: string, name: string, role: string}>}> */
    public function list(User $user): array
    {
        return array_values(ChatGroup::query()->whereHas('members', fn ($query) => $query->where('users.id', $user->id))
            ->with('members')->latest('id')->get()
            ->map(function (ChatGroup $group) use ($user): array {
                $ownMembership = $group->members->firstWhere('id', $user->id)?->getRelationValue('pivot');
                abort_unless($ownMembership instanceof Pivot, 500);
                $members = $group->members->map(function (User $member): array {
                    $pivot = $member->getRelationValue('pivot');
                    abort_unless($pivot instanceof Pivot, 500);

                    return [
                        'id' => (int) $member->id,
                        'profile_id' => $member->profileId(),
                        'name' => $member->name,
                        'role' => (string) $pivot->getAttribute('role'),
                    ];
                })->all();

                return [
                    'id' => (int) $group->id,
                    'name' => $group->name,
                    'retention_days' => (int) $group->retention_days,
                    'role' => (string) $ownMembership->getAttribute('role'),
                    'members' => array_values($members),
                ];
            })->all());
    }

    /** @param list<int> $inviteIds */
    public function create(User $creator, string $name, array $inviteIds): ChatGroup
    {
        $inviteIds = array_values(array_unique(array_map('intval', $inviteIds)));
        abort_if(count($inviteIds) > 30, 422);
        $connectedIds = ChatConnection::query()->where('status', 'accepted')
            ->where(fn ($query) => $query->where('user_one_id', $creator->id)->orWhere('user_two_id', $creator->id))
            ->get(['user_one_id', 'user_two_id'])
            ->map(fn (ChatConnection $connection): int => (int) $connection->otherUser($creator->id)?->id)->all();
        abort_unless(array_diff($inviteIds, $connectedIds) === [], 403);

        $group = DB::transaction(function () use ($creator, $name, $inviteIds): ChatGroup {
            $group = ChatGroup::query()->create(['name' => trim($name), 'creator_id' => $creator->id]);
            $group->members()->attach($creator->id, ['role' => 'admin']);
            if ($inviteIds !== []) {
                $group->members()->attach(collect($inviteIds)->mapWithKeys(fn (int $id): array => [$id => ['role' => 'member']])->all());
            }

            return $group;
        });

        User::query()->whereKey($inviteIds)->get()->each(fn (User $member) => $member->notify(new ChatActivityNotification(
            'group_added',
            ['actor' => $creator->name, 'group' => $group->name],
        )));

        return $group;
    }

    public function invite(User $actor, int $groupId, int $userId): ChatGroup
    {
        $group = $this->adminGroup($actor, $groupId);
        abort_unless(ChatConnection::query()->where('status', 'accepted')->where(function ($query) use ($actor, $userId): void {
            $query->where(fn ($pair) => $pair->where('user_one_id', $actor->id)->where('user_two_id', $userId))
                ->orWhere(fn ($pair) => $pair->where('user_one_id', $userId)->where('user_two_id', $actor->id));
        })->exists(), 403);
        abort_if($group->members()->whereKey($userId)->exists(), 409);

        $group->members()->attach($userId, ['role' => 'member']);
        User::query()->findOrFail($userId)->notify(new ChatActivityNotification(
            'group_added',
            ['actor' => $actor->name, 'group' => $group->name],
        ));

        return $group;
    }

    public function removeMember(User $actor, int $groupId, int $userId): bool
    {
        $group = $this->adminGroup($actor, $groupId);
        $member = $group->members()->whereKey($userId)->firstOrFail();
        $pivot = $member->getRelationValue('pivot');
        abort_unless($pivot instanceof Pivot, 500);
        if ($pivot->getAttribute('role') === 'admin' && $group->members()->wherePivot('role', 'admin')->count() <= 1) {
            return false;
        }

        $member->notify(new ChatActivityNotification(
            'group_removed',
            ['actor' => $actor->name, 'group' => $group->name],
        ));
        $group->members()->detach($userId);

        return true;
    }

    public function delete(User $actor, int $groupId): void
    {
        $group = $this->adminGroup($actor, $groupId);
        ChatMessage::query()->where('group_id', $group->id)->get()->each(fn (ChatMessage $message) => $message->deleteAttachmentFile());
        $group->delete();
    }

    private function adminGroup(User $actor, int $groupId): ChatGroup
    {
        $group = ChatGroup::query()->whereKey($groupId)
            ->whereHas('members', fn ($query) => $query->where('users.id', $actor->id))
            ->firstOrFail();
        $membership = $group->members()->whereKey($actor->id)->first();
        $pivot = $membership?->getRelationValue('pivot');
        abort_unless($pivot instanceof Pivot && $pivot->getAttribute('role') === 'admin', 403);

        return $group;
    }
}
