<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import Heading from '@/components/Heading.svelte';
    import { buttonVariants } from '@/components/ui/button';
    import { Separator } from '@/components/ui/separator';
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
</script>

<div class="px-4 py-6">
    <Heading
        title="Settings"
        description="Manage your profile and account settings"
    />

    <div class="flex flex-col lg:flex-row lg:space-x-12">
        <aside class="w-full max-w-xl lg:w-48">
            <!-- ITERA-12: a phone shows the links as a row of chips, not a tall list above the form. -->
            <nav
                class="flex flex-wrap gap-1.5 lg:flex-col lg:flex-nowrap lg:gap-1"
                aria-label="Settings"
            >
                {#each sidebarNavItems as item (toUrl(item.href))}
                    {@const current = url.isCurrentOrParentUrl(item.href, url.currentUrl)}
                    <Link
                        href={toUrl(item.href)}
                        aria-current={current ? 'page' : undefined}
                        class={cn(
                            buttonVariants({ variant: 'ghost', size: 'sm' }),
                            'h-9 rounded-full border border-border px-3.5 lg:h-9 lg:w-full lg:justify-start lg:rounded-md lg:border-transparent lg:px-4',
                            current &&
                                'border-transparent bg-muted text-foreground',
                        )}
                    >
                        {item.title}
                    </Link>
                {/each}
            </nav>
        </aside>

        <Separator class="my-5 lg:hidden" />

        <div class="flex-1 md:max-w-2xl">
            <section class="max-w-xl space-y-12">
                {@render children?.()}
            </section>
        </div>
    </div>
</div>
