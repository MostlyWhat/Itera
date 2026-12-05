<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import { isInSection, mainNavItems } from '@/lib/main-nav';
    import { toUrl } from '@/lib/utils';
    import type { Team } from '@/types';

    // ITERA-12: the phone navigation, a tab bar at the bottom of the screen as
    // in iOS apps. The thumb reaches it, and each section is one tap away. A
    // computer keeps the links in the header.
    const currentTeam = $derived(page.props.currentTeam as Team | null);
    const items = $derived(mainNavItems(currentTeam?.slug ?? null));
</script>

{#if items.length > 0}
    <nav
        aria-label="Sections"
        class="tab-bar fixed inset-x-0 bottom-0 z-40 border-t border-border/80 bg-background/85 pb-[env(safe-area-inset-bottom)] backdrop-blur-xl backdrop-saturate-150 lg:hidden"
    >
        <ul class="mx-auto grid h-14 max-w-xl grid-cols-5">
            {#each items as item (toUrl(item.href))}
                {@const current = isInSection(item, page.url)}
                {@const Icon = item.icon}
                <li class="flex">
                    <Link
                        href={toUrl(item.href)}
                        aria-current={current ? 'page' : undefined}
                        class="flex flex-1 flex-col items-center justify-center gap-0.5 text-[0.6875rem] leading-none font-medium transition-opacity duration-100 [-webkit-tap-highlight-color:transparent] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset active:opacity-60 {current
                            ? 'text-primary'
                            : 'text-muted-foreground'}"
                    >
                        {#if Icon}
                            <Icon class="size-6" />
                        {/if}
                        <span>{item.title}</span>
                    </Link>
                </li>
            {/each}
        </ul>
    </nav>
{/if}

<style>
    /* A solid bar when the user asks for less transparency. */
    @media (prefers-reduced-transparency: reduce) {
        .tab-bar {
            background-color: var(--background);
            backdrop-filter: none;
        }
    }
</style>
