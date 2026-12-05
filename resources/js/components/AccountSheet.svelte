<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import Add from 'carbon-icons-svelte/lib/Add.svelte';
    import Book from 'carbon-icons-svelte/lib/Book.svelte';
    import Checkmark from 'carbon-icons-svelte/lib/Checkmark.svelte';
    import ChevronRight from 'carbon-icons-svelte/lib/ChevronRight.svelte';
    import LogoGithub from 'carbon-icons-svelte/lib/LogoGithub.svelte';
    import Logout from 'carbon-icons-svelte/lib/Logout.svelte';
    import CalendarSettings from 'carbon-icons-svelte/lib/CalendarSettings.svelte';
    import ColorPalette from 'carbon-icons-svelte/lib/ColorPalette.svelte';
    import Group from 'carbon-icons-svelte/lib/Group.svelte';
    import Locked from 'carbon-icons-svelte/lib/Locked.svelte';
    import UserAvatar from 'carbon-icons-svelte/lib/UserAvatar.svelte';
    import CreateTeamModal from '@/components/CreateTeamModal.svelte';
    import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
    import { Drawer, DrawerContent, DrawerDescription, DrawerTitle } from '@/components/ui/drawer';
    import { getInitials } from '@/lib/initials';
    import { switchTeam } from '@/lib/switch-team';
    import { toUrl } from '@/lib/utils';
    import { logout } from '@/routes';
    import { edit as editAppearance } from '@/routes/appearance';
    import { edit as editPlanning } from '@/routes/planning';
    import { edit as editProfile } from '@/routes/profile';
    import { edit as editSecurity } from '@/routes/security';
    import { index as teamsIndex } from '@/routes/teams';
    import type { Team, User } from '@/types';

    // ITERA-12: the account sheet of the phone app. The avatar in the top bar
    // opens it. It holds what the header menus hold on a computer: the teams,
    // the settings, the project links, and Log out. Rows are 44 px high, the
    // HIG minimum for a touch target.
    let { open = $bindable(false) }: { open?: boolean } = $props();

    const user = $derived(page.props.auth.user as User);
    const currentTeam = $derived(page.props.currentTeam as Team | null);
    const teams = $derived((page.props.teams ?? []) as Team[]);

    let creating = $state(false);

    // iOS Settings style: each row has a small colored icon.
    const settingsRows = [
        { title: 'Profile', href: editProfile(), icon: UserAvatar, tint: 'bg-primary' },
        { title: 'Security', href: editSecurity(), icon: Locked, tint: 'bg-slate-500' },
        { title: 'Teams', href: teamsIndex(), icon: Group, tint: 'bg-teal-600' },
        { title: 'Appearance', href: editAppearance(), icon: ColorPalette, tint: 'bg-sky-600' },
        { title: 'Planning', href: editPlanning(), icon: CalendarSettings, tint: 'bg-orange-600' },
    ];

    const pick = (team: Team) => {
        open = false;

        if (team.id !== currentTeam?.id) {
            switchTeam(team, currentTeam?.slug);
        }
    };

    // The dialog opens after the sheet closes, so the two never stack.
    const newTeam = () => {
        open = false;
        setTimeout(() => (creating = true), 250);
    };

    const row =
        'flex min-h-11 w-full items-center gap-3 px-4 py-2 text-start text-[0.9375rem] transition-colors active:bg-muted [-webkit-tap-highlight-color:transparent] focus-visible:bg-muted focus-visible:outline-none';
    const group = 'divide-y divide-border overflow-hidden rounded-xl border border-border bg-card';
</script>

<Drawer bind:open shouldScaleBackground={false}>
    <DrawerContent class="max-h-[92dvh] bg-background pb-[env(safe-area-inset-bottom)]">
        <div class="flex items-center gap-3 px-5 pt-3 pb-4">
            <Avatar class="size-12 overflow-hidden rounded-full">
                {#if user.avatar}
                    <AvatarImage src={user.avatar} alt="" />
                {/if}
                <AvatarFallback class="bg-muted text-base font-semibold text-foreground">
                    {getInitials(user.name)}
                </AvatarFallback>
            </Avatar>
            <div class="min-w-0">
                <DrawerTitle class="truncate text-base font-semibold">{user.name}</DrawerTitle>
                <DrawerDescription class="truncate">{user.email}</DrawerDescription>
            </div>
        </div>

        <div class="flex min-h-0 flex-1 flex-col gap-6 overflow-y-auto overscroll-contain px-4 pb-6">
            <section aria-labelledby="account-teams" class="flex flex-col gap-1.5">
                <h2 id="account-teams" class="px-4 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                    Teams
                </h2>
                <div class={group}>
                    {#each teams as team (team.id)}
                        <button type="button" class={row} onclick={() => pick(team)} data-test="account-team">
                            <span class="min-w-0 flex-1 truncate">{team.name}</span>
                            {#if currentTeam?.id === team.id}
                                <Checkmark class="size-5 shrink-0 text-primary" />
                                <span class="sr-only">, current team</span>
                            {/if}
                        </button>
                    {/each}
                    <button type="button" class="{row} text-primary" onclick={newTeam}>
                        <Add class="size-5 shrink-0" />
                        New team
                    </button>
                </div>
            </section>

            <section aria-labelledby="account-settings" class="flex flex-col gap-1.5">
                <h2 id="account-settings" class="px-4 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                    Settings
                </h2>
                <div class={group}>
                    {#each settingsRows as item (item.title)}
                        {@const Icon = item.icon}
                        <Link href={toUrl(item.href)} class={row} onclick={() => (open = false)}>
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-md {item.tint} text-white">
                                <Icon class="size-4" />
                            </span>
                            <span class="flex-1">{item.title}</span>
                            <ChevronRight class="size-4 shrink-0 text-muted-foreground" />
                        </Link>
                    {/each}
                </div>
            </section>

            <div class={group}>
                <a href="https://github.com/MostlyWhat/Itera" target="_blank" rel="noopener noreferrer" class={row}>
                    <LogoGithub class="size-5 shrink-0 text-muted-foreground" />
                    <span class="flex-1">Repository</span>
                </a>
                <a href="https://github.com/MostlyWhat/Itera#readme" target="_blank" rel="noopener noreferrer" class={row}>
                    <Book class="size-5 shrink-0 text-muted-foreground" />
                    <span class="flex-1">Documentation</span>
                </a>
            </div>

            <div class={group}>
                <Link
                    href={logout()}
                    as="button"
                    class="{row} text-destructive"
                    onclick={() => router.flushAll()}
                    data-test="account-logout"
                >
                    <Logout class="size-5 shrink-0" />
                    Log out
                </Link>
            </div>
        </div>
    </DrawerContent>
</Drawer>

<CreateTeamModal bind:open={creating} />
