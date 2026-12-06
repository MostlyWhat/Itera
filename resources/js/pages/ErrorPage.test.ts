import { render, screen } from '@testing-library/svelte';
import { expect, test, vi } from 'vite-plus/test';
import ErrorPage from './ErrorPage.svelte';

const props = vi.hoisted(() => ({
    auth: { user: null as null | { id: number } },
    currentTeam: null as null | { slug: string },
}));

vi.mock('@inertiajs/svelte', async (original) => ({
    ...(await original<typeof import('@inertiajs/svelte')>()),
    page: { props },
}));

test('a missing page names the error and offers a way home', () => {
    render(ErrorPage, { props: { status: 404 } });

    expect(
        screen.getByRole('heading', { level: 1, name: 'Page not found' }),
    ).toBeTruthy();
    expect(screen.getByText('Error 404')).toBeTruthy();
    expect(
        screen.getByRole('link', { name: 'Go to the home page' }),
    ).toBeTruthy();
    expect(screen.getByRole('button', { name: 'Go back' })).toBeTruthy();
});

test('a server error offers "Try again"', () => {
    render(ErrorPage, { props: { status: 500 } });

    expect(
        screen.getByRole('heading', {
            level: 1,
            name: 'Itera could not load this page',
        }),
    ).toBeTruthy();
    expect(screen.getByRole('button', { name: 'Try again' })).toBeTruthy();
});

test('a signed-in user goes to their dashboard', () => {
    props.auth.user = { id: 1 };
    props.currentTeam = { slug: 'study-team' };

    render(ErrorPage, { props: { status: 403 } });

    const link = screen.getByRole('link', { name: 'Go to your dashboard' });

    expect(link.getAttribute('href')).toContain('/study-team/dashboard');
});

test('an unknown status falls back to the server error text', () => {
    render(ErrorPage, { props: { status: 418 } });

    expect(screen.getByText('Error 418')).toBeTruthy();
    expect(
        screen.getByRole('heading', {
            level: 1,
            name: 'Itera could not load this page',
        }),
    ).toBeTruthy();
});
