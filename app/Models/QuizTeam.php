<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $quiz_id
 * @property int $leader_id
 * @property string $name
 * @property array<int, int> $member_ids
 * @property array<int, array{id:int,name:string}> $members
 * @property array<int, int> $invitee_ids
 */
class QuizTeam extends Model
{
    protected $fillable = ['quiz_id', 'leader_id', 'name', 'member_ids', 'members', 'invitee_ids'];

    protected function casts(): array
    {
        return ['member_ids' => 'array', 'members' => 'array', 'invitee_ids' => 'array'];
    }

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** @return BelongsTo<User, $this> */
    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    /** @return HasMany<QuizTeamSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(QuizTeamSession::class, 'team_id');
    }
}
