<?php

namespace App\Http\Controllers\Sprints;

use App\Enums\ClosingStatus;
use App\Http\Controllers\Controller;
use App\Models\Sprint;
use App\Models\SprintCommitment;
use App\Queries\TargetSuggestion;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The history of the team's past Sprints (ITERA-11): the goal, the committed
 * and completed points, and the retrospective of each week, newest first.
 *
 * Every value comes from what the Sprint saved: the commitments keep the
 * task titles and points of that week (ITERA-04), and the review saves the
 * completed points and the closing statuses (ITERA-10). Later changes to the
 * tasks do not change the history.
 */
class SprintHistoryController extends Controller
{
    public function __invoke(Request $request, TargetSuggestion $suggestion): Response
    {
        $team = $request->user()->currentTeam;

        // Load time: the page shows first, then the history loads in a second
        // request. Both props load in one request (the "history" group).
        return Inertia::render('sprints/History', [
            'sprints' => Inertia::defer(fn () => $team->sprints()
                ->whereDate('week_end', '<', today())
                ->with(['commitments', 'retrospective'])
                ->get()
                ->map(fn (Sprint $sprint) => $this->row($sprint))
                ->values(), 'history'),
            'suggestion' => Inertia::defer(fn () => $suggestion->forTeam($team), 'history'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Sprint $sprint): array
    {
        $reviewed = $sprint->review_completed_at !== null;
        $count = fn (ClosingStatus $status) => $sprint->commitments
            ->filter(fn (SprintCommitment $commitment) => $commitment->closing_status === $status)
            ->count();

        return [
            'id' => $sprint->id,
            'weekStart' => $sprint->week_start->toDateString(),
            'weekEnd' => $sprint->week_end->toDateString(),
            'goal' => $sprint->goal,
            'targetPoints' => $sprint->target_points,
            'committedPoints' => $sprint->committedPoints(),
            'completedPoints' => $reviewed ? (int) $sprint->completed_points : null,
            'reviewed' => $reviewed,
            'needsReview' => $sprint->needsReview(),
            'taskCount' => $sprint->commitments->count(),
            'closing' => $reviewed ? [
                'done' => $count(ClosingStatus::Done),
                'carriedOver' => $count(ClosingStatus::CarriedOver),
                'dropped' => $count(ClosingStatus::Dropped),
            ] : null,
            'retrospective' => $sprint->retrospective?->only(['went_well', 'blockers', 'improve_next']),
        ];
    }
}
