<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';
    import AppWordmark from '@/components/AppWordmark.svelte';
    import { buttonVariants } from '@/components/ui/button';
    import { cn, toUrl } from '@/lib/utils';
    import { dashboard, home } from '@/routes';
    import type { Team } from '@/types';

    let { status }: { status: number } = $props();

    // ITERA-12: one page for the errors a user can meet in production.
    const messages: Record<number, { title: string; description: string }> = {
        403: {
            title: 'You do not have access to this page',
            description: 'This page belongs to a team that you are not a member of. Ask the team owner for an invitation.',
        },
        404: {
            title: 'Page not found',
            description: 'The page does not exist, or it moved. Check the address, or start again from your dashboard.',
        },
        429: {
            title: 'Too many requests',
            description: 'Itera got too many requests from you in a short time. Wait one minute, then try again.',
        },
        500: {
            title: 'Itera could not load this page',
            description: 'An error occurred on the server. Your saved work is safe. Try again in a few minutes.',
        },
        503: {
            title: 'Itera is down for maintenance',
            description: 'We are updating Itera. Your saved work is safe. Try again in a few minutes.',
        },
    };

    const message = $derived(messages[status] ?? messages[500]);
    const canRetry = $derived(status === 429 || status >= 500);

    const user = $derived(page.props.auth?.user);
    const currentTeam = $derived(page.props.currentTeam as Team | null);
    const homeUrl = $derived(
        user && currentTeam ? toUrl(dashboard(currentTeam.slug)) : toUrl(home()),
    );
</script>

<AppHead title={message.title} />

<main
    class="flex min-h-svh flex-col items-center justify-center bg-background px-4 py-16 text-foreground"
>
    <div class="w-full max-w-md">
        <Link href={toUrl(home())} class="inline-flex items-center gap-2.5 rounded-md">
            <span
                class="flex size-8 items-center justify-center rounded-md bg-primary text-primary-foreground"
            >
                <AppLogoIcon class="size-5" />
            </span>
            <AppWordmark class="h-3.5" />
            <span class="sr-only">Itera home</span>
        </Link>

        <p class="mt-12 font-mono text-sm text-muted-foreground tabular-nums">
            Error {status}
        </p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-balance">
            {message.title}
        </h1>
        <p class="mt-3 text-pretty text-muted-foreground">
            {message.description}
        </p>

        <div class="mt-8 flex flex-wrap gap-3">
            {#if canRetry}
                <button
                    type="button"
                    class={cn(buttonVariants(), 'h-11 px-5')}
                    onclick={() => window.location.reload()}
                >
                    Try again
                </button>
                <Link href={homeUrl} class={cn(buttonVariants({ variant: 'outline' }), 'h-11 px-5')}>
                    {user && currentTeam ? 'Go to your dashboard' : 'Go to the home page'}
                </Link>
            {:else}
                <Link href={homeUrl} class={cn(buttonVariants(), 'h-11 px-5')}>
                    {user && currentTeam ? 'Go to your dashboard' : 'Go to the home page'}
                </Link>
                <button
                    type="button"
                    class={cn(buttonVariants({ variant: 'outline' }), 'h-11 px-5')}
                    onclick={() => window.history.back()}
                >
                    Go back
                </button>
            {/if}
        </div>
    </div>
</main>
