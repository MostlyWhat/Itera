<script module lang="ts">
    export type Suggestion = { points: number; sprints: number; average: number };
</script>

<script lang="ts">
    // A suggested point target under a target field (ITERA-11): the average
    // of the last reviewed sprints. "Use" fills the field, and the user can
    // still type any other number.
    let { suggestion, inputId }: { suggestion: Suggestion; inputId: string } = $props();

    const use = () => {
        const input = document.getElementById(inputId);

        if (input instanceof HTMLInputElement) {
            input.value = String(suggestion.points);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.focus();
        }
    };
</script>

<p class="text-xs text-pretty text-muted-foreground">
    Suggested:
    <span class="font-medium text-foreground tabular-nums">{suggestion.points} points</span>, the average of your last
    {suggestion.sprints === 1 ? 'reviewed sprint' : `${suggestion.sprints} reviewed sprints`}.
    <button
        type="button"
        class="rounded-sm font-medium text-primary underline-offset-2 transition-colors hover:underline focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
        onclick={use}
    >
        Use {suggestion.points}
    </button>
</p>
