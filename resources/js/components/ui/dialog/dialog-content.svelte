<script lang="ts">
	import { Dialog as DialogPrimitive } from "bits-ui";
	import XIcon from 'carbon-icons-svelte/lib/Close.svelte';
	import { Button } from "@/components/ui/button/index.js";
	import { cn, type WithoutChildrenOrChild } from "@/lib/utils.js";
	import DialogOverlay from "./dialog-overlay.svelte";
	import DialogPortal from "./dialog-portal.svelte";
	import type { Snippet } from "svelte";
	import type { ComponentProps } from "svelte";
	import { getContext } from "svelte";
	import { Drawer as DrawerPrimitive } from "vaul-svelte";

	let {
		ref = $bindable(null),
		class: className,
		portalProps,
		children,
		showCloseButton = true,
		...restProps
	}: WithoutChildrenOrChild<DialogPrimitive.ContentProps> & {
		portalProps?: WithoutChildrenOrChild<ComponentProps<typeof DialogPortal>>;
		children: Snippet;
		showCloseButton?: boolean;
	} = $props();

	// ITERA-12: the root tells the content when the dialog is a phone sheet.
	const sheet = getContext<{ current: boolean } | undefined>("itera-dialog-sheet");
</script>

{#if sheet?.current}
	<DrawerPrimitive.Portal>
		<DrawerPrimitive.Overlay
			data-slot="dialog-overlay"
			class="fixed inset-0 z-50 bg-black/40"
		/>
		<DrawerPrimitive.Content
			bind:ref
			data-slot="dialog-content"
			{...restProps as DrawerPrimitive.ContentProps}
			class={cn(
				"grid gap-5 text-sm",
				className,
				"bg-popover text-popover-foreground fixed inset-x-0 top-auto bottom-0 left-0 z-50 m-0 max-h-[92dvh] w-full max-w-none translate-x-0 translate-y-0 overflow-y-auto overscroll-contain rounded-t-[1.25rem] rounded-b-none px-5 pt-2 pb-[calc(1.25rem+env(safe-area-inset-bottom))] outline-none ring-0 shadow-[0_-8px_32px_-12px_rgb(0_0_0_/_0.25)]"
			)}
		>
			<div aria-hidden="true" class="bg-muted-foreground/30 mx-auto mb-1 h-[5px] w-9 shrink-0 rounded-full"></div>
			{@render children?.()}
			{#if showCloseButton}
				<DialogPrimitive.Close data-slot="dialog-close">
					{#snippet child({ props })}
						<Button variant="ghost" class="absolute top-3 right-3" size="icon-sm" {...props}>
							<XIcon />
							<span class="sr-only">Close</span>
						</Button>
					{/snippet}
				</DialogPrimitive.Close>
			{/if}
		</DrawerPrimitive.Content>
	</DrawerPrimitive.Portal>
{:else}

<DialogPortal {...portalProps}>
	<DialogOverlay />
	<DialogPrimitive.Content
		bind:ref
		data-slot="dialog-content"
		class={cn(
			"bg-popover text-popover-foreground data-open:animate-in data-closed:animate-out data-closed:fade-out-0 data-open:fade-in-0 data-closed:zoom-out-95 data-open:zoom-in-95 ring-foreground/10 grid max-w-[calc(100%_-_2rem)] gap-6 rounded-xl p-6 text-sm ring-1 duration-100 sm:max-w-md fixed top-1/2 left-1/2 z-50 w-full -translate-x-1/2 -translate-y-1/2 outline-none",
			className
		)}
		{...restProps}
	>
		{@render children?.()}
		{#if showCloseButton}
			<DialogPrimitive.Close data-slot="dialog-close">
				{#snippet child({ props })}
					<Button variant="ghost" class="absolute top-4 right-4" size="icon-sm" {...props}>
						<XIcon  />
						<span class="sr-only">Close</span>
					</Button>
				{/snippet}
			</DialogPrimitive.Close>
		{/if}
	</DialogPrimitive.Content>
</DialogPortal>
{/if}
