import { render, screen } from '@testing-library/svelte';
import { expect, test } from 'vite-plus/test';
import SubtaskProgress from './SubtaskProgress.svelte';

test('shows the count, and says it in words for a screen reader', () => {
    render(SubtaskProgress, {
        props: { progress: { done: 2, total: 5, percent: 40 } },
    });

    expect(screen.getByText('2/5').getAttribute('aria-hidden')).toBe('true');
    expect(screen.getByText('2 of 5 subtasks done')).toBeTruthy();
    expect(screen.getByTitle('40% of the subtasks done')).toBeTruthy();
});
