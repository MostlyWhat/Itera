<script lang="ts">
    import type { Snippet } from 'svelte';
    import AppContent from '@/components/AppContent.svelte';
    import AppHeader from '@/components/AppHeader.svelte';
    import AppShell from '@/components/AppShell.svelte';
    import { Toaster } from '@/components/ui/sonner';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
        children,
    }: {
        breadcrumbs?: BreadcrumbItem[];
        children?: Snippet;
    } = $props();
</script>

<AppShell variant="header">
    <!-- ITERA-12: the first Tab stop moves past the navigation to the page. -->
    <a
        href="#main-content"
        class="sr-only z-50 rounded-md bg-primary text-sm font-medium text-primary-foreground focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:px-4 focus:py-2"
    >
        Skip to main content
    </a>
    <AppHeader {breadcrumbs} />
    <AppContent variant="header" id="main-content" tabindex={-1} class="outline-none">
        {@render children?.()}
    </AppContent>
    <Toaster />
</AppShell>
