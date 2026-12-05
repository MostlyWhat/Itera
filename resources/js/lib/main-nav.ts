import Calendar from 'carbon-icons-svelte/lib/Calendar.svelte';
import Grid from 'carbon-icons-svelte/lib/Grid.svelte';
import Help from 'carbon-icons-svelte/lib/Help.svelte';
import ListChecked from 'carbon-icons-svelte/lib/ListChecked.svelte';
import ListNumbered from 'carbon-icons-svelte/lib/ListNumbered.svelte';
import { archive, dashboard, guide, priority } from '@/routes';
import { index as areasIndex } from '@/routes/areas';
import { index as projectsIndex } from '@/routes/projects';
import { index as sprintsIndex } from '@/routes/sprints';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

// The main sections of Itera. The header shows them on a computer, and the tab
// bar shows them on a phone (ITERA-12). Apple's HIG allows five tabs at most.
export type MainNavItem = NavItem & {
    // Other paths that belong to this section, for the current-tab mark.
    sectionPaths: string[];
};

export function mainNavItems(team: string | null): MainNavItem[] {
    if (team === null) {
        return [];
    }

    return [
        {
            title: 'This week',
            href: dashboard(team),
            icon: Grid,
            sectionPaths: [],
        },
        {
            title: 'Projects',
            href: projectsIndex(team),
            icon: ListChecked,
            sectionPaths: [toUrl(areasIndex(team)), toUrl(archive(team))],
        },
        {
            title: 'Priority',
            href: priority(team),
            icon: ListNumbered,
            sectionPaths: [],
        },
        {
            title: 'Sprints',
            href: sprintsIndex(team),
            icon: Calendar,
            sectionPaths: [],
        },
        { title: 'Guide', href: guide(team), icon: Help, sectionPaths: [] },
    ];
}

// True when the path is the section page or a page under it.
export function isInSection(item: MainNavItem, path: string): boolean {
    const clean = path.split(/[?#]/)[0].replace(/\/+$/, '');

    return [toUrl(item.href), ...item.sectionPaths].some((base) => {
        const root = new URL(base, 'http://itera.local').pathname.replace(
            /\/+$/,
            '',
        );

        return clean === root || clean.startsWith(`${root}/`);
    });
}
