<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Close from 'carbon-icons-svelte/lib/Close.svelte';
    import Result from 'carbon-icons-svelte/lib/Result.svelte';
    import { Button, buttonVariants } from '@/components/ui/button';
    import { formatWeekRange } from '@/lib/dates';
    import { review as reviewSprint } from '@/routes/sprints';

    // A reminder to review a sprint whose week has ended (ITERA-10). It never
    // blocks the page: "Later" hides it until the next browser session.
    let {
        team,
        sprint,
    }: {
        team: string;
        sprint: { id: number; weekStart: string; weekEnd: string; waiting: number };
    } = $props();

    const key = $derived(`itera.review-later.${sprint.id}`);
    let hidden = $state(false);

    $effect(() => {
        try {
            hidden = sessionStorage.getItem(key) === '1';
        } catch {
            hidden = false;
        }
    });

    const later = () => {
        hidden = true;
        try {
            sessionStorage.setItem(key, '1');
        } catch {
            // The reminder comes back on the next page load.
        }
    };
</script>

{#if !hidden}
    <aside
        aria-label="Sprint review"
        class="flex items-start gap-3 rounded-lg border border-primary/30 bg-primary/5 py-3 pr-2 pl-4 sm:items-center"
    >
        <Result class="mt-0.5 size-5 shrink-0 text-primary sm:mt-0" aria-hidden="true" />
        <!-- ITERA-12: on a phone the button goes under the text, so the text keeps the full width. -->
        <div class="flex min-w-0 flex-1 flex-col items-start gap-3 sm:flex-row sm:items-center sm:gap-4">
            <p class="min-w-0 flex-1 text-sm text-pretty">
                <span class="font-medium">Review the sprint of {formatWeekRange(sprint.weekStart, sprint.weekEnd)}.</span>
                <span class="text-muted-foreground">
                    See your points, write a short retrospective, and decide on unfinished tasks.
                    {#if sprint.waiting > 1}{sprint.waiting - 1} more {sprint.waiting === 2 ? 'sprint waits' : 'sprints wait'} after it.{/if}
                </span>
            </p>
            <Link href={reviewSprint({ current_team: team, sprint: sprint.id })} class={buttonVariants({ size: 'sm', class: 'shrink-0' })}>
                Review now
            </Link>
        </div>
        <Button variant="ghost" size="icon" class="-mt-1 size-8 shrink-0 text-muted-foreground sm:mt-0" aria-label="Remind me later" onclick={later}>
            <Close class="size-4" />
        </Button>
    </aside>
{/if}
