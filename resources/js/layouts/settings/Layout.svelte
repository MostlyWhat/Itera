<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import Heading from '@/components/Heading.svelte';
    import { buttonVariants } from '@/components/ui/button';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { cn, toUrl } from '@/lib/utils';
    import { edit as editAppearance } from '@/routes/appearance';
    import { edit as editPlanning } from '@/routes/planning';
    import { edit as editProfile } from '@/routes/profile';
    import { edit as editSecurity } from '@/routes/security';
    import { index as teams } from '@/routes/teams';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const sidebarNavItems: NavItem[] = [
        {
            title: 'Profile',
            href: editProfile(),
        },
        {
            title: 'Security',
            href: editSecurity(),
        },
        {
            title: 'Teams',
            href: teams(),
        },
        {
            title: 'Appearance',
            href: editAppearance(),
        },
        {
            title: 'Planning',
            href: editPlanning(),
        },
    ];

    const url = currentUrlState();

    // On a phone, scroll the segmented control so the current page shows.
    let segments = $state<HTMLElement | null>(null);

    $effect(() => {
        void url.currentUrl;
        segments
            ?.querySelector('[aria-current="page"]')
            ?.scrollIntoView({ inline: 'center', block: 'nearest' });
    });

    const currentTitle = $derived(
        sidebarNavItems.find((item) => url.isCurrentOrParentUrl(item.href, url.currentUrl))?.title ?? 'Settings',
    );
</script>

<!--
    ITERA-12: a phone shows the settings as an iOS app page: a large title with
    the section name, a segmented control that scrolls sideways, and each block
    of the page in an inset card. A computer keeps the side list.
-->
<div class="px-4 pt-4 pb-6 lg:py-6">
    <div class="hidden lg:block">
        <Heading
            title="Settings"
            description="Manage your profile and account settings"
        />
    </div>
    <p class="mb-4 type-title lg:hidden" aria-hidden="true">{currentTitle}</p>

    <div class="flex flex-col lg:flex-row lg:space-x-12">
        <aside class="w-full max-w-xl lg:w-48">
            <nav
                class="-mx-4 mb-5 flex snap-x scroll-px-4 gap-1 overflow-x-auto px-4 lg:mx-0 lg:mb-0 lg:flex-col lg:gap-1 lg:overflow-visible lg:px-0"
                aria-label="Settings"
                bind:this={segments}
            >
                <div class="flex shrink-0 gap-1 rounded-full bg-muted p-1 lg:contents">
                    {#each sidebarNavItems as item (toUrl(item.href))}
                        {@const current = url.isCurrentOrParentUrl(item.href, url.currentUrl)}
                        <Link
                            href={toUrl(item.href)}
                            aria-current={current ? 'page' : undefined}
                            class={cn(
                                buttonVariants({ variant: 'ghost', size: 'sm' }),
                                'h-8 shrink-0 snap-start rounded-full px-3.5 text-muted-foreground hover:bg-transparent lg:h-9 lg:w-full lg:justify-start lg:rounded-md lg:px-4 lg:text-foreground lg:hover:bg-muted',
                                current &&
                                    'bg-background text-foreground shadow-sm hover:bg-background lg:bg-muted lg:shadow-none',
                            )}
                        >
                            {item.title}
                        </Link>
                    {/each}
                </div>
            </nav>
        </aside>

        <div class="flex-1 md:max-w-2xl">
            <section
                class="max-w-xl space-y-5 lg:space-y-12 max-lg:[&>*:not(.sr-only)]:rounded-2xl max-lg:[&>*:not(.sr-only)]:border max-lg:[&>*:not(.sr-only)]:border-border max-lg:[&>*:not(.sr-only)]:bg-card max-lg:[&>*:not(.sr-only)]:p-4"
            >
                {@render children?.()}
            </section>
        </div>
    </div>
</div>
