import {
    afterEach,
    beforeEach,
    describe,
    expect,
    test,
    vi,
} from 'vite-plus/test';
import {
    addDays,
    formatWeekRange,
    isSameDay,
    parseDate,
    toDateString,
    weekName,
} from './dates';

describe('parseDate', () => {
    test('reads a server date as local midnight, so the day does not shift', () => {
        const date = parseDate('2026-11-23');

        expect([date.getFullYear(), date.getMonth(), date.getDate()]).toEqual([
            2026, 10, 23,
        ]);
        expect(date.getHours()).toBe(0);
    });
});

describe('addDays and toDateString', () => {
    test('add days across a month and a year', () => {
        expect(toDateString(addDays(parseDate('2026-11-30'), 1))).toBe(
            '2026-12-01',
        );
        expect(toDateString(addDays(parseDate('2026-12-31'), 1))).toBe(
            '2027-01-01',
        );
        expect(toDateString(addDays(parseDate('2026-03-01'), -1))).toBe(
            '2026-02-28',
        );
    });

    test('do not change the original date', () => {
        const start = parseDate('2026-11-23');
        addDays(start, 5);

        expect(toDateString(start)).toBe('2026-11-23');
    });
});

test('isSameDay ignores the time of day', () => {
    expect(
        isSameDay(new Date(2026, 10, 23, 8), new Date(2026, 10, 23, 22)),
    ).toBe(true);
    expect(isSameDay(new Date(2026, 10, 23), new Date(2026, 10, 24))).toBe(
        false,
    );
});

describe('formatWeekRange', () => {
    test('shows the month once when the week is in one month', () => {
        expect(formatWeekRange('2026-11-16', '2026-11-22')).toMatch(/16 – 22$/);
    });

    test('shows both months when the week spans two months', () => {
        const label = formatWeekRange('2026-11-30', '2026-12-06');

        expect(label).toContain(' – ');
        expect(label.split(' – ')[1]).toMatch(/\D/);
    });
});

describe('weekName', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        // Monday 23 November 2026.
        vi.setSystemTime(new Date(2026, 10, 23, 10));
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    test.each([
        ['2026-11-23', 'This week'],
        ['2026-11-17', 'This week'],
        ['2026-11-24', 'Next week'],
        ['2026-11-30', 'Next week'],
    ])('names the week that starts on %s "%s"', (start, name) => {
        expect(weekName(start)).toBe(name);
    });

    test('names a later or earlier week by its first day', () => {
        expect(weekName('2026-12-01')).toMatch(/^Week of /);
        expect(weekName('2026-11-16')).toMatch(/^Week of /);
    });
});
