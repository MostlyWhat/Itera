<script lang="ts">
    import type { Snippet } from 'svelte';
    import {
        Drawer,
        DrawerContent,
        DrawerDescription,
        DrawerFooter,
        DrawerHeader,
        DrawerTitle,
        DrawerTrigger,
    } from '@/components/ui/drawer';
    import {
        Sheet,
        SheetContent,
        SheetDescription,
        SheetFooter,
        SheetHeader,
        SheetTitle,
        SheetTrigger,
    } from '@/components/ui/sheet';
    import { IsMobile } from '@/hooks/is-mobile.svelte';
    import { cn } from '@/lib/utils';

    // ITERA-12: one panel, two forms. A phone gets a bottom sheet with a grabber
    // that the thumb can drag down to close, as in iOS. A wider screen keeps the
    // side panel. The body scrolls, and the header and footer stay in place.
    let {
        open = $bindable(false),
        side = 'right',
        title,
        description,
        titleClass,
        headerClass,
        footerClass,
        sheetClass,
        trigger,
        header,
        footer,
        children,
    }: {
        open?: boolean;
        side?: 'left' | 'right';
        title: string;
        description?: string;
        titleClass?: string;
        headerClass?: string;
        footerClass?: string;
        sheetClass?: string;
        trigger?: Snippet<[Record<string, unknown>]>;
        header?: Snippet;
        footer?: Snippet;
        children: Snippet;
    } = $props();

    const phone = new IsMobile();
</script>

{#if phone.current}
    <Drawer bind:open shouldScaleBackground={false}>
        {#if trigger}
            <DrawerTrigger>
                {#snippet child({ props })}
                    {@render trigger(props)}
                {/snippet}
            </DrawerTrigger>
        {/if}
        <DrawerContent class="max-h-[92dvh] pb-[env(safe-area-inset-bottom)]">
            <DrawerHeader class={cn('gap-1 border-b border-border px-5 pt-3 pb-4', headerClass)}>
                <DrawerTitle class={cn('text-base', titleClass)}>{title}</DrawerTitle>
                {#if description}
                    <DrawerDescription>{description}</DrawerDescription>
                {/if}
                {@render header?.()}
            </DrawerHeader>
            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
                {@render children()}
            </div>
            {#if footer}
                <DrawerFooter class={cn('mt-0 flex-row flex-wrap items-center gap-2 border-t border-border px-5 py-3', footerClass)}>
                    {@render footer()}
                </DrawerFooter>
            {/if}
        </DrawerContent>
    </Drawer>
{:else}
    <Sheet bind:open>
        {#if trigger}
            <SheetTrigger>
                {#snippet child({ props })}
                    {@render trigger(props)}
                {/snippet}
            </SheetTrigger>
        {/if}
        <SheetContent {side} class={cn('gap-0 p-0', sheetClass)}>
            <SheetHeader class={cn('gap-2 border-b border-border px-6 pt-5 pr-14 pb-4', headerClass)}>
                <SheetTitle class={cn('text-base', titleClass)}>{title}</SheetTitle>
                {#if description}
                    <SheetDescription>{description}</SheetDescription>
                {/if}
                {@render header?.()}
            </SheetHeader>
            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
                {@render children()}
            </div>
            {#if footer}
                <SheetFooter class={cn('flex-row flex-wrap items-center gap-2 border-t border-border px-6 py-3', footerClass)}>
                    {@render footer()}
                </SheetFooter>
            {/if}
        </SheetContent>
    </Sheet>
{/if}
