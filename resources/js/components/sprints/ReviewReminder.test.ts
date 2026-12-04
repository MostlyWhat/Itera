import { render, screen } from '@testing-library/svelte';
import userEvent from '@testing-library/user-event';
import { expect, test } from 'vite-plus/test';
import ReviewReminder from './ReviewReminder.svelte';

const props = (waiting = 1) => ({
    team: 'study',
    sprint: { id: 7, weekStart: '2026-11-16', weekEnd: '2026-11-22', waiting },
});

test('links to the review of the sprint', () => {
    render(ReviewReminder, { props: props() });

    const link = screen.getByRole('link', { name: 'Review now' });

    expect(link.getAttribute('href')).toContain('/study/sprints/7/review');
    expect(
        screen.getByRole('complementary', { name: 'Sprint review' }),
    ).toBeTruthy();
});

test('tells how many more sprints wait for a review', () => {
    render(ReviewReminder, { props: props(3) });

    expect(screen.getByText(/2 more sprints wait after it/)).toBeTruthy();
});

test('"Remind me later" hides the reminder for this browser session', async () => {
    const user = userEvent.setup();
    render(ReviewReminder, { props: props() });

    await user.click(screen.getByRole('button', { name: 'Remind me later' }));

    expect(screen.queryByRole('complementary')).toBeNull();
    expect(sessionStorage.getItem('itera.review-later.7')).toBe('1');
});

test('stays hidden when the user chose later in this session', () => {
    sessionStorage.setItem('itera.review-later.7', '1');
    render(ReviewReminder, { props: props() });

    expect(screen.queryByRole('complementary')).toBeNull();
});
