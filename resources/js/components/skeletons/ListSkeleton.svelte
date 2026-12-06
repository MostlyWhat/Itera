<script lang="ts">
    import { Skeleton } from '@/components/ui/skeleton';

    // Load time: a list in a card, shown at once while the rows load in a
    // second request. `label` names what loads, for screen readers.
    let { rows = 4, label }: { rows?: number; label: string } = $props();
</script>

<div class="overflow-hidden rounded-xl border border-border bg-card" aria-busy="true" aria-live="polite">
    <span class="sr-only">Loading {label}</span>
    {#each { length: rows }, row (row)}
        <div class="flex items-center gap-3 border-t border-border px-4 py-3 first:border-t-0">
            <div class="min-w-0 flex-1 space-y-2">
                <Skeleton class="h-4 {row % 2 === 0 ? 'w-3/5' : 'w-2/5'}" />
                <Skeleton class="h-3 w-1/3" />
            </div>
            <Skeleton class="h-6 w-12 shrink-0" />
        </div>
    {/each}
</div>
