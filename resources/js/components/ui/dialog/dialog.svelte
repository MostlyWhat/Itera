<script lang="ts">
	import { Dialog as DialogPrimitive } from "bits-ui";
	import { setContext } from "svelte";
	import { Drawer as DrawerPrimitive } from "vaul-svelte";
	import { IsMobile } from "@/hooks/is-mobile.svelte";

	// ITERA-12: on a phone every dialog opens as a bottom sheet (vaul), as in
	// iOS apps. The title, description, close, and trigger parts are the same
	// bits-ui parts in both forms, so no page code changes.
	let { open = $bindable(false), ...restProps }: DialogPrimitive.RootProps = $props();

	const phone = new IsMobile();
	setContext("itera-dialog-sheet", {
		get current() {
			return phone.current;
		},
	});
</script>

{#if phone.current}
	<DrawerPrimitive.Root bind:open shouldScaleBackground={false} {...restProps as DrawerPrimitive.RootProps} />
{:else}
	<DialogPrimitive.Root bind:open {...restProps} />
{/if}
