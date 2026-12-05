<?php

namespace App\Queries;

use App\Enums\SprintStatus;
use App\Models\Sprint;
use App\Models\Team;

/**
 * A story point target for the next Sprint, from the points that the team
 * really completed (ITERA-10). It is the average of the completed points of
 * the last SPRINTS reviewed Sprints, up to and including the one under review.
 * ITERA-11 uses the same average when the user plans a new Sprint.
 */
class TargetSuggestion
{
    /**
     * The number of past Sprints in the average.
     */
    public const SPRINTS = 3;

    /**
     * @param  int|null  $completed  The completed points of `$sprint` before its review saves them.
     * @return array{points: int, sprints: int, average: float}|null
     */
    public function for(Sprint $sprint, ?int $completed = null): ?array
    {
        $earlier = $sprint->team->sprints()
            ->where('status', SprintStatus::Completed->value)
            ->whereKeyNot($sprint->id)
            ->whereDate('week_start', '<', $sprint->week_start->toDateString())
            ->reorder('week_start', 'desc')
            ->limit(self::SPRINTS - 1)
            ->pluck('completed_points')
            ->filter(fn ($points) => $points !== null)
            ->map(fn ($points) => (int) $points);

        return self::fromPoints(
            $earlier->prepend($completed ?? (int) $sprint->completed_points)->all(),
        );
    }

    /**
     * The suggestion for a new Sprint of the team: the average of the last
     * SPRINTS reviewed Sprints (ITERA-11). Null before the first review.
     *
     * @return array{points: int, sprints: int, average: float}|null
     */
    public function forTeam(Team $team): ?array
    {
        $points = $team->sprints()
            ->where('status', SprintStatus::Completed->value)
            ->whereNotNull('completed_points')
            ->reorder('week_start', 'desc')
            ->limit(self::SPRINTS)
            ->pluck('completed_points')
            ->map(fn ($points) => (int) $points)
            ->all();

        return self::fromPoints($points);
    }

    /**
     * The suggestion from a list of completed points, newest first. It uses
     * no database, so a unit test can check the math. With no completed
     * points at all, there is nothing to suggest.
     *
     * @param  array<int>  $points
     * @return array{points: int, sprints: int, average: float}|null
     */
    public static function fromPoints(array $points): ?array
    {
        if (array_sum($points) === 0) {
            return null;
        }

        $average = array_sum($points) / count($points);

        return [
            'points' => max(1, (int) round($average)),
            'sprints' => count($points),
            'average' => round($average, 1),
        ];
    }
}
