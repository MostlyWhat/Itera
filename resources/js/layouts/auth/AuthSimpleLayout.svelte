<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';
    import AppWordmark from '@/components/AppWordmark.svelte';
    import WeekFrame from '@/components/WeekFrame.svelte';
    import { home } from '@/routes';

    let {
        title = '',
        description = '',
        children,
    }: {
        title?: string;
        description?: string;
        children?: Snippet;
    } = $props();
</script>

<div
    class="relative flex min-h-svh flex-col overflow-x-clip bg-background text-foreground"
>
    <!-- ITERA-12: a phone shows the form as an app screen, with no week lines. -->
    <WeekFrame class="hidden sm:grid" />

    <header class="relative pt-[env(safe-area-inset-top)] sm:border-b sm:border-border sm:bg-background">
        <div
            class="mx-auto flex h-16 max-w-7xl items-center px-5 sm:px-10 lg:px-4"
        >
            <Link href={home()} class="flex items-center gap-2.5">
                <span
                    class="flex size-8 items-center justify-center rounded-md bg-primary text-primary-foreground"
                >
                    <AppLogoIcon class="size-5" />
                </span>
                <AppWordmark class="h-3.5" />
            </Link>
        </div>
    </header>

    <main
        class="relative mx-auto grid w-full max-w-7xl flex-1 grid-cols-7 sm:px-6 lg:px-0"
    >
        <!-- The form sits on Tuesday to Friday on large screens. -->
        <div
            class="col-span-7 bg-background px-5 pt-6 pb-10 sm:col-span-5 sm:col-start-2 sm:px-8 sm:py-24 lg:col-span-3 lg:col-start-3 max-sm:[&_input:not([type=checkbox])]:h-12 max-sm:[&_input:not([type=checkbox])]:rounded-xl max-sm:[&_input:not([type=checkbox])]:text-base max-sm:[&_[data-slot=button].w-full]:h-12 max-sm:[&_[data-slot=button].w-full]:rounded-xl max-sm:[&_[data-slot=button].w-full]:text-base"
        >
            <div class="mx-auto w-full max-w-sm">
                <div class="mb-8 space-y-2">
                    <h1
                        class="text-3xl leading-tight font-semibold tracking-[-0.02em] text-balance"
                    >
                        {title}
                    </h1>
                    {#if description}
                        <p class="text-sm text-muted-foreground">
                            {description}
                        </p>
                    {/if}
                </div>
                {@render children?.()}
            </div>
        </div>
    </main>
</div>
