<script lang="ts">
    import { Skeleton } from '@/components/ui/skeleton';

    // Load time: the board page shows this shape at once, while the board data
    // loads in a second request. It has the same size as the board, so the
    // page does not jump when the data arrives.
</script>

<div class="flex flex-col gap-6" aria-busy="true" aria-live="polite">
    <span class="sr-only">Loading the board</span>
    <header class="space-y-3">
        <h1 class="type-title">This week</h1>
        <Skeleton class="h-4 w-56" />
        <div class="max-w-md space-y-2 pt-2">
            <Skeleton class="h-3 w-24" />
            <Skeleton class="h-2 w-full" />
        </div>
    </header>

    <div class="flex gap-2 md:hidden">
        {#each { length: 3 }, index (index)}
            <Skeleton class="h-9 flex-1 rounded-lg" />
        {/each}
    </div>

    <div class="-mx-4 flex gap-3 overflow-hidden px-4 md:mx-0 md:grid md:grid-cols-3 md:px-0">
        {#each { length: 3 }, column (column)}
            <div class="w-[85%] shrink-0 space-y-2 rounded-xl border border-border bg-card p-2 md:w-auto">
                <Skeleton class="m-2 h-4 w-24" />
                {#each { length: column === 0 ? 3 : 2 }, card (card)}
                    <div class="space-y-3 rounded-lg border border-border bg-background p-3">
                        <Skeleton class="h-4 w-4/5" />
                        <Skeleton class="h-3 w-1/2" />
                    </div>
                {/each}
            </div>
        {/each}
    </div>
</div>
