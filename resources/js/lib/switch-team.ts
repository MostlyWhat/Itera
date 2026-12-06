import { router } from '@inertiajs/svelte';
import { switchMethod } from '@/routes/teams';
import type { Team } from '@/types';

// Switches the current team, then opens the same page for the new team. The
// header menu and the phone account sheet both use it.
export function switchTeam(
    team: Team,
    previousTeamSlug: string | undefined,
): void {
    router.visit(switchMethod(team.slug), {
        onFinish: () => {
            if (!previousTeamSlug || typeof window === 'undefined') {
                router.reload();

                return;
            }

            const currentUrl = `${window.location.pathname}${window.location.search}${window.location.hash}`;
            const segment = `/${previousTeamSlug}`;

            if (currentUrl.includes(segment)) {
                router.visit(currentUrl.replace(segment, `/${team.slug}`), {
                    replace: true,
                });

                return;
            }

            router.reload();
        },
    });
}
