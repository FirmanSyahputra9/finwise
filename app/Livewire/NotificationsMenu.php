<?php

namespace App\Livewire;

use App\Models\AppRelease;
use App\Models\ChatConnection;
use App\Models\DatabaseNotification as AppDatabaseNotification;
use App\Models\QuizTeam;
use App\Models\QuizTeamSession;
use App\Models\User;
use App\Notifications\ChatActivityNotification;
use App\Notifications\QuizTeamNotification;
use App\Notifications\ReleaseLogNotification;
use App\Support\ReleaseLogRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class NotificationsMenu extends Component
{
    public bool $open = false;

    /** @var array<int, string> */
    #[Locked]
    public array $seenNotificationIds = [];

    #[Locked]
    public ?int $currentTeamGameSessionId = null;

    #[Locked]
    public ?string $latestReleaseVersion = null;

    public function mount(ReleaseLogRepository $releaseLog): void
    {
        if (request()->routeIs('quiz.team-games.show')) {
            $sessionId = request()->route('session');
            $this->currentTeamGameSessionId = is_numeric($sessionId) ? (int) $sessionId : null;
        }

        $user = $this->authenticatedUser();
        $latestRelease = $releaseLog->all()[0] ?? null;
        $this->latestReleaseVersion = $latestRelease === null ? null : $latestRelease['version'];
        $releaseNotification = null;

        if ($latestRelease !== null) {
            $releaseNotification = $user->notifications()
                ->where('data->type', 'app_release')
                ->where(fn ($query) => $query
                    ->where('data->release_version', $latestRelease['version'])
                    ->orWhere('data->message_params->version', $latestRelease['version']))
                ->latest()
                ->first();

            if ($releaseNotification === null) {
                $user->notify(new ReleaseLogNotification($latestRelease['version']));
                $releaseNotification = $user->notifications()->latest()->first();
            }
        }

        $ringKey = 'release-notification-rung.'.$user->getKey();
        $shouldRingRelease = $releaseNotification !== null
            && $releaseNotification->read_at === null
            && session()->get($ringKey) !== $this->latestReleaseVersion;

        if ($shouldRingRelease) {
            $releaseNotification->forceFill(['created_at' => now()])->save();
        }

        $latestNotificationIds = $this->notificationsForMenu($releaseNotification)->pluck('id')->all();

        if ($shouldRingRelease) {
            $this->seenNotificationIds = array_values(array_diff($latestNotificationIds, [$releaseNotification->id]));
            session()->put($ringKey, $latestRelease['version']);

            return;
        }

        $this->seenNotificationIds = $latestNotificationIds;
    }

    public function pollNotifications(): void
    {
        $releaseNotification = $this->latestReleaseNotification();
        $latestNotificationIds = $this->notificationsForMenu($releaseNotification)->pluck('id')->all();
        $newNotificationIds = array_values(array_diff($latestNotificationIds, $this->seenNotificationIds));
        $this->seenNotificationIds = $latestNotificationIds;

        if ($newNotificationIds !== []) {
            $notifications = $this->authenticatedUser()->notifications()->whereIn('id', $newNotificationIds)->oldest()->get()
                ->map(fn (DatabaseNotification $notification): array => $this->notificationToast($notification))
                ->all();

            $this->dispatch('notification-arrived', notifications: $notifications);
        }

        $userId = (int) Auth::id();
        $session = QuizTeamSession::query()->where('status', 'active')->latest('id')->get()
            ->first(fn (QuizTeamSession $candidate): bool => collect($candidate->roster_snapshot)
                ->contains(fn (array $member): bool => (int) $member['id'] === $userId));

        if ($session && $this->currentTeamGameSessionId !== (int) $session->id) {
            $this->redirectRoute('quiz.team-games.show', ['session' => $session->id], navigate: true);
        }
    }

    /** @return array{title: string} */
    private function notificationToast(DatabaseNotification $notification): array
    {
        $data = $notification->data;

        return [
            'title' => isset($data['title_key']) ? __('ui.'.$data['title_key']) : ($data['title'] ?? __('ui.financial_activity')),
        ];
    }

    public function toggleOpen(): void
    {
        $this->open = ! $this->open;
    }

    public function markRead(string $id): void
    {
        $notification = $this->notification($id);
        abort_unless(! in_array($notification?->data['type'] ?? null, ['quiz_team_invitation', 'chat_connection_request'], true), 422);
        $notification?->markAsRead();
    }

    public function openAppRelease(string $id, ReleaseLogRepository $releaseLog): void
    {
        $notification = $this->notification($id);
        abort_unless($notification && ($notification->data['type'] ?? null) === 'app_release', 404);
        $releaseId = (int) ($notification->data['release_id'] ?? 0);
        $version = $releaseId > 0
            ? AppRelease::query()->whereNotNull('published_at')->findOrFail($releaseId)->version
            : ($notification->data['release_version'] ?? $notification->data['message_params']['version'] ?? null);
        abort_unless(is_string($version) && $releaseLog->find($version) !== null, 404);
        $notification->markAsRead();
        $this->redirectRoute('updates', ['release' => $version], navigate: true);
    }

    public function markAllRead(): void
    {
        $this->authenticatedUser()->unreadNotifications()->get()
            ->reject(fn (DatabaseNotification $notification): bool => in_array($notification->data['type'] ?? null, ['quiz_team_invitation', 'chat_connection_request'], true))
            ->each->markAsRead();
    }

    public function deleteAll(): void
    {
        $this->authenticatedUser()->notifications()->update(['deleted_at' => now()]);
    }

    public function delete(string $id): void
    {
        $notification = $this->notification($id);
        abort_unless(! in_array($notification?->data['type'] ?? null, ['quiz_team_invitation', 'chat_connection_request'], true), 422);
        $notification?->delete();
        if ($notification) {
            $this->dispatch('deletion-made', type: 'notification', id: $notification->id);
        }
    }

    public function acceptTeamInvitation(string $id): void
    {
        $notification = $this->teamInvitationNotification($id);
        $userId = (int) Auth::id();
        $teamId = (int) ($notification->data['message_params']['team_id'] ?? 0);
        abort_if($teamId < 1, 404);

        $team = DB::transaction(function () use ($teamId, $userId): QuizTeam {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $team = QuizTeam::query()->whereKey($teamId)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($userId, array_map('intval', $team->invitee_ids ?? []), true), 404);
            if (QuizTeamSession::query()->where('team_id', $teamId)->exists()) {
                throw ValidationException::withMessages(['teamInvitation' => __('ui.quiz_team_roster_locked')]);
            }
            $connected = ChatConnection::query()->where('status', 'accepted')->where(function ($query) use ($team, $userId): void {
                $query->where(fn ($pair) => $pair->where('user_one_id', $team->leader_id)->where('user_two_id', $userId))
                    ->orWhere(fn ($pair) => $pair->where('user_one_id', $userId)->where('user_two_id', $team->leader_id));
            })->exists();
            abort_unless($connected, 403);

            $alreadyOnActiveTeam = QuizTeam::query()->whereKeyNot($teamId)->whereNotNull('member_ids')
                ->whereDoesntHave('sessions', fn ($query) => $query->where('status', 'completed'))
                ->get(['member_ids'])->contains(fn (QuizTeam $otherTeam): bool => in_array($userId, array_map('intval', $otherTeam->member_ids ?? []), true));
            if ($alreadyOnActiveTeam) {
                throw ValidationException::withMessages(['teamInvitation' => __('ui.quiz_team_one_active_team')]);
            }

            $user = User::query()->findOrFail($userId);
            $team->update([
                'invitee_ids' => array_values(array_diff(array_map('intval', $team->invitee_ids ?? []), [$userId])),
                'member_ids' => [...array_map('intval', $team->member_ids ?? []), $userId],
                'members' => [...($team->members ?? []), ['id' => $userId, 'name' => $user->name]],
            ]);
            foreach (QuizTeam::query()->whereKeyNot($teamId)->whereNotNull('invitee_ids')->get(['id', 'invitee_ids']) as $otherTeam) {
                $invitees = array_map('intval', $otherTeam->invitee_ids ?? []);
                if (in_array($userId, $invitees, true)) {
                    $otherTeam->update(['invitee_ids' => array_values(array_diff($invitees, [$userId]))]);
                }
            }

            return $team;
        });

        $this->authenticatedUser()->notifications()->get()
            ->filter(fn (DatabaseNotification $item): bool => ($item->data['type'] ?? null) === 'quiz_team_invitation')
            ->each->markAsRead();
        User::query()->findOrFail($team->leader_id)->notify(new QuizTeamNotification('accepted', ['team' => $team->name, 'actor' => $this->authenticatedUser()->name]));
        session()->flash('status', __('ui.quiz_team_joined', ['name' => $team->name]));
        $this->redirectRoute('quiz.teams.for', ['quiz' => $team->quiz_id], navigate: true);
    }

    public function declineTeamInvitation(string $id): void
    {
        $notification = $this->teamInvitationNotification($id);
        $userId = (int) Auth::id();
        $teamId = (int) ($notification->data['message_params']['team_id'] ?? 0);
        abort_if($teamId < 1, 404);

        DB::transaction(function () use ($teamId, $userId): void {
            $team = QuizTeam::query()->whereKey($teamId)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($userId, array_map('intval', $team->invitee_ids ?? []), true), 404);
            $team->update(['invitee_ids' => array_values(array_diff(array_map('intval', $team->invitee_ids ?? []), [$userId]))]);
        });

        $notification->markAsRead();
    }

    public function respondToChatConnection(string $id, bool $accept): void
    {
        $notification = $this->notification($id);
        abort_unless($notification && ($notification->data['type'] ?? null) === 'chat_connection_request', 404);
        $connectionId = (int) ($notification->data['connection_id'] ?? 0);
        abort_if($connectionId < 1, 404);
        $userId = (int) Auth::id();
        $notificationSenderId = $notification->data['sender_id'] ?? null;

        $connection = DB::transaction(function () use ($connectionId, $userId, $accept, $notificationSenderId): ChatConnection {
            $connection = ChatConnection::query()->whereKey($connectionId)->lockForUpdate()->firstOrFail();
            abort_unless($connection->status === 'pending', 404);
            abort_if((int) $connection->user_one_id !== $userId && (int) $connection->user_two_id !== $userId, 404);
            abort_unless((int) $connection->requested_by !== $userId, 403);
            abort_unless(! isset($notificationSenderId) || (int) $connection->requested_by === (int) $notificationSenderId, 404);

            if ($accept) {
                $connection->update(['status' => 'accepted']);
            } else {
                $connection->delete();
            }

            return $connection;
        });

        $notification->markAsRead();

        if ($accept) {
            User::query()->findOrFail($connection->requested_by)->notify(new ChatActivityNotification(
                'connection_accepted',
                ['actor' => $this->authenticatedUser()->name],
            ));
        }
    }

    private function teamInvitationNotification(string $id): DatabaseNotification
    {
        $notification = $this->notification($id);
        abort_unless($notification && ($notification->data['type'] ?? null) === 'quiz_team_invitation', 404);

        return $notification;
    }

    private function notification(string $id): ?DatabaseNotification
    {
        return $this->authenticatedUser()->notifications()->whereKey($id)->first();
    }

    public function render(): View
    {
        $releaseNotification = $this->latestReleaseNotification();
        $notifications = $this->notificationsForMenu($releaseNotification);
        $this->prepareLegacyChatConnectionNotifications($notifications);
        $timezone = config('app.display_timezone', 'Asia/Jakarta');

        foreach ($notifications as $notification) {
            $localCreatedAt = new Carbon((string) $notification->created_at);
            $localCreatedAt
                ->timezone($timezone)
                ->locale(app()->getLocale());

            $notification->display_time = $localCreatedAt->diffForHumans();
            $notification->display_datetime = $localCreatedAt->translatedFormat('j M Y, H:i');
        }

        $legacyTypes = ['Pemasukan' => 'income', 'Pengeluaran' => 'expense', 'Transfer' => 'transfer'];
        foreach ($notifications as $notification) {
            $data = $notification->data;
            if (isset($data['title_key'])) {
                continue;
            }

            $titleKey = match ($data['title'] ?? '') {
                'Transaksi berhasil disimpan' => 'notification_saved',
                'Transaksi offline tersinkron' => 'notification_offline_synced',
                'Budget terlampaui' => 'notification_budget_reached',
                'Budget hampir habis' => 'notification_budget_low',
                default => null,
            };
            if (! $titleKey) {
                continue;
            }

            $data['title_key'] = $titleKey;
            $message = $data['message'] ?? '';
            if (preg_match('/^(Pemasukan|Pengeluaran|Transfer) sebesar (IDR [\d.]+) (?:telah dicatat|berhasil disimpan)\.$/u', $message, $matches)) {
                $data['message_key'] = $titleKey === 'notification_offline_synced' ? 'notification_offline_recorded' : 'notification_recorded';
                $data['message_params'] = ['type' => $legacyTypes[$matches[1]], 'amount' => $matches[2]];
            } elseif (preg_match('/^Pengeluaran kategori (.+) mencapai (IDR [\d.]+) dari budget (IDR [\d.]+)\.$/u', $message, $matches)) {
                $data['message_key'] = 'notification_budget_detail';
                $data['message_params'] = ['category' => $matches[1], 'spent' => $matches[2], 'budget' => $matches[3]];
            }
            $notification->data = $data;
        }

        return view('livewire.shared.notifications-menu', [
            'unreadCount' => $this->nonReleaseNotificationsQuery()->whereNull('read_at')->count()
                + (int) ($releaseNotification !== null && $releaseNotification->read_at === null),
            'notifications' => $notifications,
        ]);
    }

    /** @return MorphMany<AppDatabaseNotification, User> */
    private function nonReleaseNotificationsQuery(): MorphMany
    {
        return $this->authenticatedUser()->notifications()->where(fn ($query) => $query
            ->whereNull('data->type')
            ->orWhere('data->type', '!=', 'app_release'));
    }

    private function latestReleaseNotification(): ?AppDatabaseNotification
    {
        if ($this->latestReleaseVersion === null) {
            return null;
        }

        return $this->authenticatedUser()->notifications()
            ->where('data->type', 'app_release')
            ->where(fn ($query) => $query
                ->where('data->release_version', $this->latestReleaseVersion)
                ->orWhere('data->message_params->version', $this->latestReleaseVersion))
            ->latest()
            ->first();
    }

    private function authenticatedUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * @return Collection<int, AppDatabaseNotification>
     */
    private function notificationsForMenu(?AppDatabaseNotification $releaseNotification): Collection
    {
        $notifications = $this->nonReleaseNotificationsQuery()->latest()->limit(8)->get();

        if ($releaseNotification !== null) {
            $notifications->push($releaseNotification);
        }

        return $notifications->unique('id')->sortByDesc(fn (AppDatabaseNotification $notification) => $notification->created_at)->values();
    }

    /** @param Collection<int, AppDatabaseNotification> $notifications */
    private function prepareLegacyChatConnectionNotifications(Collection $notifications): void
    {
        foreach ($notifications as $notification) {
            $data = $notification->data;
            if (($data['type'] ?? null) !== 'chat_activity' || ($data['title_key'] ?? null) !== 'chat_connection_request_title' || isset($data['connection_id'])) {
                continue;
            }

            $senderName = $data['message_params']['sender'] ?? null;
            if (! is_string($senderName) || $senderName === '') {
                continue;
            }

            $senderIds = User::query()->where('name', $senderName)->pluck('id');
            $connections = ChatConnection::query()->where('status', 'pending')->whereIn('requested_by', $senderIds)
                ->where(fn ($query) => $query->where('user_one_id', Auth::id())->orWhere('user_two_id', Auth::id()))
                ->limit(2)->get();
            if ($connections->count() !== 1) {
                continue;
            }

            $connection = $connections->first();
            $data['type'] = 'chat_connection_request';
            $data['connection_id'] = $connection->id;
            $data['sender_id'] = $connection->requested_by;
            $notification->forceFill(['data' => $data])->save();
        }
    }
}
