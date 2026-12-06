import { router } from '@inertiajs/svelte';
import { toast } from 'svelte-sonner';

export const networkErrorMessage =
    'Itera could not reach the server. Check your connection, then try again.';

// ITERA-12: a request that cannot reach the server (no Wi-Fi on a phone, for
// example) shows a message. The page and the form values stay as they are.
export function initializeRequestErrors(): void {
    router.on('networkError', (event) => {
        event.preventDefault();
        toast.error(networkErrorMessage);
    });
}
