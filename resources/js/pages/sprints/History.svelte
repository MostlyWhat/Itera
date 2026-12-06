<script module lang="ts">
    import { history, index } from '@/routes/sprints';
    import type { Team } from '@/types';

    export const layout = (props: { currentTeam?: Team | null }) => ({
        breadcrumbs: [
            { title: 'Sprints', href: index(props.currentTeam?.slug ?? '') },
            { title: 'History', href: history(props.currentTeam?.slug ?? '') },
        ],
    });
</script>

<script lang="ts">
    import { Deferred, Link, page } from '@inertiajs/svelte';
    import ChevronDown from 'carbon-icons-svelte/lib/ChevronDown.svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ListSkeleton from '@/components/skeletons/ListSkeleton.svelte';
    import type { Suggestion } from '@/components/sprints/TargetHint.svelte';
    import { buttonVariants } from '@/components/ui/button';
    import { formatShortDate, formatWeekRange } from '@/lib/dates';
    import { cn } from '@/lib/utils';
    import { review, show } from '@/routes/sprints';

    type HistorySprint = {
        id: number;
        weekStart: string;
        weekEnd: string;
        goal: string | null;
        targetPoints: number | null;
        committedPoints: number;
        completedPoints: number | null;
        reviewed: boolean;
        needsReview: boolean;
        taskCount: number;
        closing: { done: number; carriedOver: number; dropped: number } | null;
        retrospective: { went_well: string | null; blockers: string | null; improve_next: string | null } | null;
    };

    // The past sprints of the team, newest first (ITERA-11). Every number is
    // the one the sprint saved, so later task edits do not change it.
    // Load time: both props load after the page shows (deferred props).
    let { sprints = [], suggestion = null }: { sprints?: HistorySprint[]; suggestion?: Suggestion | null } = $props();

    const team = $derived((page.props.currentTeam as Team).slug);

    // The chart shows the last eight weeks, oldest on the left.
    const chart = $derived(sprints.slice(0, 8).reverse());
    const scale = $derived(
        Math.max(1, ...chart.map((s) => Math.max(s.committedPoints, s.completedPoints ?? 0, s.targetPoints ?? 0))),
    );
    const height = (points: number) => `${(points / scale) * 100}%`;

    const percent = (sprint: HistorySprint) =>
        sprint.completedPoints === null || sprint.committedPoints === 0
            ? null
            : Math.round((sprint.completedPoints / sprint.committedPoints) * 100);

    const notes = (sprint: HistorySprint) =>
        sprint.retrospective === null
            ? []
            : [
                  { label: 'What went well', text: sprint.retrospective.went_well },
                  { label: 'What got in the way', text: sprint.retrospective.blockers },
                  { label: 'What to change next sprint', text: sprint.retrospective.improve_next },
              ].filter((note) => note.text);

    const plural = (count: number, one: string, many: string) => `${count} ${count === 1 ? one : many}`;
</script>

<AppHead title="Sprint history" />

<div class="flex flex-col gap-10 px-4 py-8 sm:py-10">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex max-w-xl flex-col gap-1">
            <h1 class="type-title">Sprint history</h1>
            <p class="text-sm text-pretty text-muted-foreground">
                What you planned and what you finished, week by week. A past week keeps the results its review saved.
            </p>
        </div>
        <Link href={index(team)} class={buttonVariants({ variant: 'outline' })}>Plan a sprint</Link>
    </header>

    <Deferred data={['sprints', 'suggestion']}>
        {#snippet fallback()}
            <ListSkeleton rows={4} label="the sprint history" />
        {/snippet}
    {#if sprints.length === 0}
        <div class="flex flex-col items-start gap-3 rounded-lg border border-dashed border-border px-5 py-6">
            <p class="text-sm">
                <span class="font-medium">No past sprints yet.</span>
                <span class="text-muted-foreground">A sprint shows here after its week ends.</span>
            </p>
            <Link href={index(team)} class={buttonVariants({ variant: 'outline', size: 'sm' })}>Go to sprints</Link>
        </div>
    {:else}
        <section aria-labelledby="points-title" class="flex flex-col gap-4">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
                <h2 id="points-title" class="type-section">Points per week</h2>
                <ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground" aria-hidden="true">
                    <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-[2px] bg-primary"></span>Completed</li>
                    <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-[2px] border border-input bg-muted"></span>Committed</li>
                    <li class="flex items-center gap-1.5"><span class="h-px w-3 bg-foreground"></span>Target</li>
                </ul>
            </div>

            <!-- The list below has every number, so screen readers skip the chart. -->
            <div class="rounded-lg border border-border bg-card px-4 pt-6 pb-3" aria-hidden="true">
                <div class="grid h-40 items-end gap-2 sm:gap-4" style:grid-template-columns={`repeat(${chart.length}, minmax(0, 5rem))`}>
                    {#each chart as sprint, i (sprint.id)}
                        <div class="relative flex h-full items-end justify-center">
                            <div class="bar relative h-full w-full max-w-14" style:--i={i}>
                                <div
                                    class="absolute inset-x-0 bottom-0 rounded-t-[3px] border border-b-0 border-input bg-muted"
                                    style:height={height(sprint.committedPoints)}
                                ></div>
                                {#if sprint.completedPoints !== null}
                                    <div
                                        class="absolute inset-x-1.5 bottom-0 rounded-t-[2px] bg-primary"
                                        style:height={height(sprint.completedPoints)}
                                    ></div>
                                {/if}
                                {#if sprint.targetPoints !== null}
                                    <div
                                        class="absolute -inset-x-1 h-px bg-foreground"
                                        style:bottom={height(sprint.targetPoints)}
                                    ></div>
                                {/if}
                            </div>
                        </div>
                    {/each}
                </div>
                <div
                    class="mt-2 grid gap-2 border-t border-border pt-2 sm:gap-4"
                    style:grid-template-columns={`repeat(${chart.length}, minmax(0, 5rem))`}
                >
                    {#each chart as sprint (sprint.id)}
                        <div class="flex flex-col items-center text-center">
                            <span class="text-xs font-medium tabular-nums">
                                {sprint.completedPoints ?? '–'}<span class="font-normal text-muted-foreground">/{sprint.committedPoints}</span>
                            </span>
                            <span class="text-[11px] text-muted-foreground tabular-nums">{formatShortDate(sprint.weekStart)}</span>
                        </div>
                    {/each}
                </div>
            </div>

            {#if suggestion}
                <p class="max-w-2xl text-sm text-pretty">
                    You completed
                    <span class="font-semibold tabular-nums">{suggestion.average}</span>
                    points on average in your last
                    {suggestion.sprints === 1 ? 'reviewed sprint' : `${suggestion.sprints} reviewed sprints`}.
                    <span class="text-muted-foreground">
                        Itera suggests a target of {suggestion.points} points for the next sprint. You can set your own when you plan it.
                    </span>
                </p>
            {:else}
                <p class="text-sm text-muted-foreground">
                    Review a sprint to get a suggested target for the next one.
                </p>
            {/if}
        </section>

        <section aria-labelledby="weeks-title" class="flex flex-col gap-3">
            <h2 id="weeks-title" class="type-section">Past weeks</h2>
            <ul class="overflow-hidden rounded-lg border border-border bg-card">
                {#each sprints as sprint (sprint.id)}
                    {@const done = percent(sprint)}
                    {@const answers = notes(sprint)}
                    <li class="border-t border-border first:border-t-0">
                        <div class="grid gap-3 px-4 py-4 sm:grid-cols-[10rem_minmax(0,1fr)_13rem] sm:gap-6">
                            <div class="flex flex-col">
                                <Link
                                    href={show({ current_team: team, sprint: sprint.id })}
                                    class="w-fit rounded-sm text-sm font-medium tabular-nums underline-offset-2 hover:underline focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                                >
                                    {formatWeekRange(sprint.weekStart, sprint.weekEnd)}
                                </Link>
                            </div>

                            <div class="flex min-w-0 flex-col gap-0.5">
                                <p class={cn('text-sm wrap-break-word', !sprint.goal && 'text-muted-foreground')}>
                                    {sprint.goal ?? 'No goal'}
                                </p>
                                <p class="text-xs text-muted-foreground tabular-nums">
                                    {#if sprint.closing}
                                        {sprint.closing.done} done · {sprint.closing.carriedOver} planned again ·
                                        {sprint.closing.dropped} back to backlog
                                    {:else}
                                        {plural(sprint.taskCount, 'task', 'tasks')}
                                    {/if}
                                </p>
                            </div>

                            <div class="flex flex-col gap-1.5 sm:items-end sm:text-right">
                                {#if sprint.reviewed && sprint.completedPoints !== null}
                                    <p class="text-sm tabular-nums">
                                        <span class="font-semibold">{sprint.completedPoints}</span>
                                        <span class="text-muted-foreground">of {sprint.committedPoints} points done</span>
                                        {#if done !== null}
                                            <span class="ml-1 text-muted-foreground">({done}%)</span>
                                        {/if}
                                    </p>
                                    <p class="text-xs text-muted-foreground tabular-nums">
                                        {sprint.targetPoints === null ? 'No target' : `Target ${sprint.targetPoints}`}
                                    </p>
                                {:else}
                                    <p class="flex items-center gap-2 text-sm sm:justify-end">
                                        <span class="rounded-sm bg-primary/10 px-1.5 py-0.5 text-xs font-medium text-primary">Needs review</span>
                                        <span class="text-muted-foreground tabular-nums">{sprint.committedPoints} points</span>
                                    </p>
                                    {#if sprint.needsReview}
                                        <Link
                                            href={review({ current_team: team, sprint: sprint.id })}
                                            class="w-fit rounded-sm text-xs font-medium text-primary underline-offset-2 hover:underline focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                                        >
                                            Review this sprint
                                        </Link>
                                    {/if}
                                {/if}
                            </div>
                        </div>

                        {#if answers.length > 0}
                            <details class="group border-t border-dashed border-border">
                                <summary
                                    class="flex cursor-pointer list-none items-center gap-1.5 px-4 py-2.5 text-xs font-medium text-muted-foreground transition-colors select-none hover:text-foreground focus-visible:bg-muted/40 focus-visible:outline-none [&::-webkit-details-marker]:hidden"
                                >
                                    <ChevronDown class="size-3.5 transition-transform duration-150 ease-out group-open:rotate-180" />
                                    Retrospective
                                </summary>
                                <dl class="grid gap-4 px-4 pb-4 sm:grid-cols-3 sm:pl-[calc(10rem+2.5rem)]">
                                    {#each answers as answer (answer.label)}
                                        <div class="flex flex-col gap-1">
                                            <dt class="text-xs text-muted-foreground">{answer.label}</dt>
                                            <dd class="text-sm text-pretty wrap-break-word whitespace-pre-line">{answer.text}</dd>
                                        </div>
                                    {/each}
                                </dl>
                            </details>
                        {/if}
                    </li>
                {/each}
            </ul>
        </section>
    {/if}
    </Deferred>
</div>

<style>
    /* The bars rise once when the page opens. With reduced motion they show at once. */
    @media (prefers-reduced-motion: no-preference) {
        .bar {
            transform-origin: bottom;
            animation: rise 320ms cubic-bezier(0.23, 1, 0.32, 1) both;
            animation-delay: calc(var(--i) * 35ms);
        }
    }

    @keyframes rise {
        from {
            transform: scaleY(0.2);
            opacity: 0;
        }
    }
</style>
