<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    CalendarClock,
    ClipboardCheck,
    ClipboardList,
    Cog,
    Gauge,
    LayoutGrid,
    Package,
    Settings,
    Users,
    Warehouse,
    Wrench,
    Building2,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage<SharedData>();
const roles = computed<string[]>(() => page.props.auth.user?.roles ?? []);

const isAdmin = computed(() => roles.value.includes('admin'));
const isLead = computed(() => roles.value.includes('karbantartas-vezeto') || isAdmin.value);

interface AppNavItem extends NavItem {
    leadOnly?: boolean;
}

const allNavItems: AppNavItem[] = [
    { title: 'Vezérlőpult', href: '/dashboard', icon: LayoutGrid },
    { title: 'Gépek', href: '/machines', icon: Cog },
    { title: 'Ütemezés', href: '/scheduling', icon: CalendarClock, leadOnly: true },
    { title: 'Tervezett karbantartások', href: '/planned-maintenance', icon: ClipboardCheck },
    { title: 'Eseti javítások', href: '/unplanned-work-orders', icon: Wrench },
    { title: 'Számlálók', href: '/counter-readings', icon: Gauge },
    { title: 'Teljesítményciklusok', href: '/performance-due', icon: ClipboardList },
    { title: 'Kiértékelések', href: '/evaluations', icon: BarChart3, leadOnly: true },
    { title: 'Alkatrészek', href: '/parts', icon: Package },
    { title: 'Raktár', href: '/stock', icon: Warehouse, leadOnly: true },
    { title: 'Alkalmazottak', href: '/employees', icon: Users, leadOnly: true },
    { title: 'Partnerek', href: '/partners', icon: Building2, leadOnly: true },
    { title: 'Beállítások', href: '/admin/settings', icon: Settings, leadOnly: true },
];

const mainNavItems = computed<NavItem[]>(() =>
    allNavItems.filter((item) => !item.leadOnly || isLead.value),
);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
