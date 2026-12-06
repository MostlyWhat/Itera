import { describe, expect, it } from 'vite-plus/test';
import { isInSection, mainNavItems } from '@/lib/main-nav';

describe('mainNavItems', () => {
    it('gives five sections for a team, the HIG limit for a tab bar', () => {
        expect(mainNavItems('mali').map((item) => item.title)).toEqual([
            'This week',
            'Projects',
            'Priority',
            'Sprints',
            'Guide',
        ]);
    });

    it('gives no sections without a team', () => {
        expect(mainNavItems(null)).toEqual([]);
    });
});

describe('isInSection', () => {
    const [week, projects, , sprints] = mainNavItems('mali');

    it('marks the section page and the pages under it', () => {
        expect(isInSection(sprints, '/mali/sprints')).toBe(true);
        expect(isInSection(sprints, '/mali/sprints/4/review?x=1')).toBe(true);
        expect(isInSection(projects, '/mali/projects/7')).toBe(true);
    });

    it('marks the archive and the areas as part of Projects', () => {
        expect(isInSection(projects, '/mali/archive')).toBe(true);
        expect(isInSection(projects, '/mali/areas')).toBe(true);
    });

    it('does not mark a page with the same start in its name', () => {
        expect(isInSection(sprints, '/mali/sprintsx')).toBe(false);
        expect(isInSection(week, '/mali/sprints')).toBe(false);
    });
});
