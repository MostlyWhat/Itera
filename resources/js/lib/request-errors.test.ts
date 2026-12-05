import { toast } from 'svelte-sonner';
import { expect, test, vi } from 'vite-plus/test';
import { initializeRequestErrors, networkErrorMessage } from './request-errors';

const on = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/svelte', () => ({ router: { on } }));
vi.mock('svelte-sonner', () => ({ toast: { error: vi.fn() } }));

test('a network error shows a message and stops the default error', () => {
    initializeRequestErrors();

    const [eventName, listener] = on.mock.calls[0] as [
        string,
        (event: Event) => void,
    ];
    const event = new CustomEvent('inertia:networkError', { cancelable: true });

    listener(event);

    expect(eventName).toBe('networkError');
    expect(event.defaultPrevented).toBe(true);
    expect(toast.error).toHaveBeenCalledWith(networkErrorMessage);
});
