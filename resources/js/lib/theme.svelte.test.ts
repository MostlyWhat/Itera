import { beforeEach, expect, test, vi } from 'vite-plus/test';
import {
    currentAppearance,
    initializeTheme,
    themeState,
    updateAppearance,
} from './theme.svelte';

// The file name ends in .svelte.test.ts, so the module state uses runes, as
// the Svelte testing docs describe. jsdom has no matchMedia, so each test
// sets the system preference.
function preferDark(dark: boolean) {
    vi.stubGlobal(
        'matchMedia',
        vi.fn().mockReturnValue({
            matches: dark,
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
        }),
    );
}

beforeEach(() => {
    preferDark(false);
    document.documentElement.classList.remove('dark');
});

test('a new visitor gets the system appearance', () => {
    initializeTheme();

    expect(currentAppearance()).toBe('system');
    expect(localStorage.getItem('appearance')).toBe('system');
});

test('the system appearance follows the system preference', () => {
    preferDark(true);
    initializeTheme();

    expect(themeState().resolvedAppearance()).toBe('dark');
    expect(document.documentElement.classList.contains('dark')).toBe(true);
});

test('a stored choice wins over the system preference', () => {
    preferDark(true);
    localStorage.setItem('appearance', 'light');
    initializeTheme();

    expect(currentAppearance()).toBe('light');
    expect(document.documentElement.classList.contains('dark')).toBe(false);
});

test('updateAppearance stores the choice and applies it', () => {
    updateAppearance('dark');

    expect(currentAppearance()).toBe('dark');
    expect(localStorage.getItem('appearance')).toBe('dark');
    expect(document.cookie).toContain('appearance=dark');
    expect(document.documentElement.style.colorScheme).toBe('dark');
});

test('a stored value that is not valid falls back to system', () => {
    localStorage.setItem('appearance', 'purple');
    initializeTheme();

    expect(currentAppearance()).toBe('system');
});
