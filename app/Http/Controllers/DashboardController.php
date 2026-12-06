<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Queries\CurrentSprintBoard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CurrentSprintBoard $board): Response
    {
        $email = strtolower($request->user()->email);

        $pendingInvitations = TeamInvitation::query()
            ->with(['inviter', 'team'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (TeamInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        $team = $request->user()->currentTeam;

        // Load time: the page shows first, then the board loads in a second
        // request (the "board" group). The board query runs one time for both
        // props of the group.
        $currentBoard = null;
        $loaded = false;
        $loadBoard = function () use ($board, $team, &$currentBoard, &$loaded) {
            if (! $loaded) {
                $currentBoard = $board->for($team);
                $loaded = true;
            }

            return $currentBoard;
        };

        return Inertia::render('Dashboard', [
            'pendingInvitations' => $pendingInvitations,
            'board' => Inertia::defer($loadBoard, 'board'),
            // A past Sprint without a review gets a reminder. It never blocks
            // the next Sprint (ITERA-10).
            'review' => $this->sprintToReview($team),
            // Without a sprint, the dashboard shows the next setup step.
            'setup' => Inertia::defer(fn () => $loadBoard() === null ? [
                'hasProject' => Project::query()->whereHas('area', fn ($area) => $area->whereBelongsTo($team))->exists(),
                'hasTask' => Task::query()->whereHas('project.area', fn ($area) => $area->whereBelongsTo($team))->exists(),
            ] : null, 'board'),
        ]);
    }

    /**
     * The oldest Sprint of the team that waits for its review.
     *
     * @return array{id: int, weekStart: string, weekEnd: string, waiting: int}|null
     */
    private function sprintToReview(Team $team): ?array
    {
        $sprints = $team->sprints()->awaitingReview()->reorder('week_start')->get();
        $oldest = $sprints->first();

        return $oldest === null ? null : [
            'id' => $oldest->id,
            'weekStart' => $oldest->week_start->toDateString(),
            'weekEnd' => $oldest->week_end->toDateString(),
            'waiting' => $sprints->count(),
        ];
    }
}
