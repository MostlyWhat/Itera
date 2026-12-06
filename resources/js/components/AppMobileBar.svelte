<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import ChevronLeft from 'carbon-icons-svelte/lib/ChevronLeft.svelte';
    import AccountSheet from '@/components/AccountSheet.svelte';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';
    import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
    import { getInitials } from '@/lib/initials';
    import { isInSection, mainNavItems } from '@/lib/main-nav';
    import { toUrl } from '@/lib/utils';
    import { dashboard } from '@/routes';
    import type { BreadcrumbItem, Team, User } from '@/types';

    // ITERA-12: the top bar of the phone app, as an iOS navigation bar. A child
    // page shows a back button to its parent. The page title shows in the bar
    // only after the large title of the page scrolls away. The avatar opens the
    // account sheet. A computer keeps the full header.
    let { breadcrumbs = [] }: { breadcrumbs?: BreadcrumbItem[] } = $props();

    const user = $derived(page.props.auth.user as User);
    const currentTeam = $derived(page.props.currentTeam as Team | null);
    const items = $derived(mainNavItems(currentTeam?.slug ?? null));
    const section = $derived(items.find((item) => isInSection(item, page.url)));
    const path = $derived(page.url.split(/[?#]/)[0]);

    const title = $derived.by(() => {
        if (breadcrumbs.length > 1) {
            return breadcrumbs[breadcrumbs.length - 1].title;
        }

        if (path.startsWith('/settings')) {
            return 'Settings';
        }

        return section?.title ?? breadcrumbs[0]?.title ?? 'Itera';
    });

    // A project page has the project list one tap away ("All projects"), and
    // its parent link opens a project page again. So it gets no back button.
    const projectsRoot = $derived(items.find((item) => item.title === 'Projects'));
    const onProjectPage = $derived(
        projectsRoot !== undefined && path.startsWith(new URL(toUrl(projectsRoot.href), 'http://itera.local').pathname),
    );
    const parent = $derived(breadcrumbs.length > 1 && !onProjectPage ? breadcrumbs[breadcrumbs.length - 2] : null);

    let accountOpen = $state(false);
    let titleShown = $state(false);
    let scrolled = $state(false);

    // Show the small title when the large title of the page leaves the screen.
    $effect(() => {
        void page.url;
        let observer: IntersectionObserver | undefined;

        const frame = requestAnimationFrame(() => {
            const heading = document.querySelector('#main-content h1');

            if (!heading) {
                titleShown = true;

                return;
            }

            titleShown = false;
            observer = new IntersectionObserver(([entry]) => (titleShown = !entry.isIntersecting), {
                rootMargin: '-56px 0px 0px 0px',
            });
            observer.observe(heading);
        });

        return () => {
            cancelAnimationFrame(frame);
            observer?.disconnect();
        };
    });

    $effect(() => {
        const update = () => (scrolled = window.scrollY > 4);

        update();
        window.addEventListener('scroll', update, { passive: true });

        return () => window.removeEventListener('scroll', update);
    });
</script>

<header
    class="mobile-bar sticky top-0 z-40 border-b pt-[env(safe-area-inset-top)] backdrop-blur-xl backdrop-saturate-150 transition-[border-color,background-color] duration-200 lg:hidden {scrolled
        ? 'border-border/80 bg-background/80'
        : 'border-transparent bg-background'}"
>
    <div class="grid h-12 grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2 px-2">
        <div class="flex min-w-0 items-center">
            {#if parent}
                <Link
                    href={toUrl(parent.href)}
                    class="flex h-11 min-w-0 items-center gap-0.5 rounded-md pr-2 text-[0.9375rem] text-primary [-webkit-tap-highlight-color:transparent] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:opacity-50"
                >
                    <ChevronLeft class="size-6 shrink-0" />
                    <span class="truncate">{parent.title}</span>
                </Link>
            {:else}
                <Link
                    href={currentTeam ? toUrl(dashboard(currentTeam.slug)) : '/'}
                    class="flex size-11 items-center justify-center rounded-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    aria-label="Itera, go to this week"
                >
                    <span class="flex size-8 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                        <AppLogoIcon class="size-5" />
                    </span>
                </Link>
            {/if}
        </div>

        <p
            class="max-w-[50vw] truncate text-center text-[0.9375rem] font-semibold transition-[opacity,visibility] duration-200 {titleShown
                ? 'visible opacity-100'
                : 'invisible opacity-0'}"
            aria-hidden={!titleShown}
        >
            {title}
        </p>

        <div class="flex justify-end">
            <button
                type="button"
                class="flex size-11 items-center justify-center rounded-full [-webkit-tap-highlight-color:transparent] focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none active:opacity-60"
                aria-label="Open your account and teams"
                onclick={() => (accountOpen = true)}
            >
                <Avatar class="size-8 overflow-hidden rounded-full">
                    {#if user.avatar}
                        <AvatarImage src={user.avatar} alt="" />
                    {/if}
                    <AvatarFallback class="bg-muted text-xs font-semibold text-foreground">
                        {getInitials(user.name)}
                    </AvatarFallback>
                </Avatar>
            </button>
        </div>
    </div>
</header>

<AccountSheet bind:open={accountOpen} />

<style>
    @media (prefers-reduced-transparency: reduce) {
        .mobile-bar {
            background-color: var(--background);
            backdrop-filter: none;
        }
    }
</style>
