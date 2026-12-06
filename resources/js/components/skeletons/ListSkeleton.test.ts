import { render, screen } from '@testing-library/svelte';
import { describe, expect, it } from 'vite-plus/test';
import ListSkeleton from '@/components/skeletons/ListSkeleton.svelte';

describe('ListSkeleton', () => {
    it('shows one placeholder row for each row and tells screen readers what loads', () => {
        const { container } = render(ListSkeleton, {
            rows: 3,
            label: 'your queue',
        });

        expect(screen.getByText('Loading your queue')).toBeTruthy();
        expect(container.querySelector('[aria-busy="true"]')).not.toBeNull();
        expect(container.querySelectorAll('.border-t').length).toBe(3);
    });
});
