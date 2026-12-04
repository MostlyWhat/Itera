import { cleanup } from '@testing-library/svelte';
import { afterEach } from 'vite-plus/test';

// Remove the components that a test rendered, so the next test starts with an
// empty page. Testing Library does this by itself only with Vitest globals.
afterEach(() => {
    cleanup();
    sessionStorage.clear();
    localStorage.clear();
});
