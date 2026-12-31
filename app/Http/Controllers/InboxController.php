<?php

namespace App\Http\Controllers;

use App\Models\Action;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The in-app inbox: the user's delivered cues (database notifications raised when
 * their actions fired). Read endpoints are scoped to the authenticated user's own
 * notifications, so one user can never view or mutate another's.
 */
class InboxController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $timezone = $user->timezone ?? (string) config('app.timezone');
        $notifications = $user->notifications()->latest()->limit(50)->get();
        $actionTitles = $this->actionTitles($user, $notifications);

        $notifications = $notifications
            ->map(function (DatabaseNotification $notification) use ($actionTitles, $timezone): array {
                $actionId = $notification->data['action_id'] ?? null;
                $firedAt = isset($notification->data['fired_at'])
                    ? Date::parse($notification->data['fired_at'])->setTimezone($timezone)
                    : null;

                return [
                    'id' => $notification->id,
                    'type' => $notification->data['type'] ?? 'action_due',
                    'action_id' => $actionId,
                    'intention_id' => $notification->data['intention_id'] ?? null,
                    'title' => $notification->data['title'] ?? null,
                    'action_title' => $actionId === null ? null : $actionTitles->get($actionId),
                    'fired_at' => $firedAt?->toIso8601String(),
                    'fired_today' => $firedAt?->isToday() ?? false,
                    'change_reason' => $notification->data['change_reason'] ?? null,
                    'approach' => $notification->data['approach'] ?? null,
                    'read_at' => $notification->read_at?->toIso8601String(),
                ];
            })
            ->values();

        return Inertia::render('inbox', [
            'notifications' => $notifications,
        ]);
    }

    /**
     * What each cue is for, by action id. Read here rather than stored with the
     * cue, so the ones delivered before this was shown are named as well.
     *
     * @param  Collection<int, DatabaseNotification>  $notifications
     * @return Collection<int, string>
     */
    private function actionTitles(User $user, Collection $notifications): Collection
    {
        return Action::query()
            ->whereIn('id', $notifications->pluck('data.action_id')->filter()->unique())
            ->whereRelation('intention', 'user_id', $user->id)
            ->pluck('title', 'id');
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
