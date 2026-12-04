import { expect, test } from 'vite-plus/test';
import { cn, toUrl } from './utils';

test('cn joins classes and drops empty values', () => {
    expect(cn('flex', { hidden: false }, null, undefined, 'gap-2')).toBe(
        'flex gap-2',
    );
});

test('cn keeps the last of two conflicting Tailwind classes', () => {
    expect(cn('px-2 text-sm', 'px-4')).toBe('text-sm px-4');
});

test('toUrl accepts a string or a Wayfinder route', () => {
    expect(toUrl('/dashboard')).toBe('/dashboard');
    expect(toUrl({ url: '/sprints/1', method: 'get' })).toBe('/sprints/1');
});
