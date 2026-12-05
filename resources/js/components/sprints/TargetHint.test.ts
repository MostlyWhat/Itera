import { render, screen } from '@testing-library/svelte';
import userEvent from '@testing-library/user-event';
import { afterEach, expect, test } from 'vite-plus/test';
import TargetHint from './TargetHint.svelte';

// The hint fills a target field that the page renders, so each test adds one.
function targetField(value = '') {
    const input = document.createElement('input');
    input.id = 'sprint-target';
    input.type = 'number';
    input.value = value;
    document.body.append(input);

    return input;
}

afterEach(() => document.getElementById('sprint-target')?.remove());

test('shows the suggested target and how many sprints it comes from', () => {
    targetField();
    render(TargetHint, {
        props: {
            suggestion: { points: 12, sprints: 3, average: 11.7 },
            inputId: 'sprint-target',
        },
    });

    expect(screen.getByText('12 points')).toBeTruthy();
    expect(screen.getByText(/last 3 reviewed sprints/)).toBeTruthy();
});

test('says "sprint" for one reviewed sprint', () => {
    targetField();
    render(TargetHint, {
        props: {
            suggestion: { points: 7, sprints: 1, average: 7 },
            inputId: 'sprint-target',
        },
    });

    expect(screen.getByText(/last reviewed sprint\./)).toBeTruthy();
});

test('"Use" fills the target field and leaves it free to change', async () => {
    const user = userEvent.setup();
    const input = targetField('5');
    render(TargetHint, {
        props: {
            suggestion: { points: 12, sprints: 3, average: 11.7 },
            inputId: 'sprint-target',
        },
    });

    await user.click(screen.getByRole('button', { name: 'Use 12' }));

    expect(input.value).toBe('12');
    expect(document.activeElement).toBe(input);

    await user.clear(input);
    await user.type(input, '20');

    expect(input.value).toBe('20');
});
