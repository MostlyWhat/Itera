import { render, screen } from '@testing-library/svelte';
import { expect, test } from 'vite-plus/test';
import PointsMeter from './PointsMeter.svelte';

// `target` is also a Svelte mount option, so the props go under `props`.
test('shows the committed points against the target', () => {
    render(PointsMeter, { props: { committed: 8, target: 13 } });

    const meter = screen.getByRole('meter', { name: 'Planned story points' });

    expect(meter.getAttribute('aria-valuenow')).toBe('8');
    expect(meter.getAttribute('aria-valuemax')).toBe('13');
    expect(screen.getByText('of 13 points')).toBeTruthy();
    expect(screen.queryByText(/over target/)).toBeNull();
});

test('warns when the plan is over the target', () => {
    render(PointsMeter, { props: { committed: 16, target: 13 } });

    expect(screen.getByText('3 over target')).toBeTruthy();
});

test('shows only the planned points when the sprint has no target', () => {
    render(PointsMeter, { props: { committed: 5, target: null } });

    expect(screen.getByText('points planned')).toBeTruthy();
    expect(screen.queryByRole('meter')).toBeNull();
});
