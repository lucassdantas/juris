import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/react';
import { Banknote, Briefcase, CalendarDays, CircleDot, CreditCard, FileText, UsersRound, Users } from 'lucide-react';
import AppLogo from './app-logo';

// Navegação do redesign. Itens entram conforme cada fase é entregue.
const mainNavItems: NavItem[] = [
    {
        title: 'Meu Dia',
        url: '/dashboard',
        icon: CircleDot,
    },
    {
        title: 'Processos',
        url: '/processos',
        icon: Briefcase,
    },
    {
        title: 'Agenda',
        url: '/agenda',
        icon: CalendarDays,
    },
    {
        title: 'Financeiro',
        url: '/financeiro',
        icon: Banknote,
    },
    {
        title: 'Pessoas',
        url: '/pessoas',
        icon: Users,
    },
    {
        title: 'Documentos',
        url: '/documentos',
        icon: FileText,
    },
];

// Seção "Escritório": Equipe (Fase 6) · Plano e cobrança (Fase 7).
const officeNavItems: NavItem[] = [
    {
        title: 'Equipe',
        url: '/equipe',
        icon: UsersRound,
    },
    {
        title: 'Plano e cobrança',
        url: '/cobranca',
        icon: CreditCard,
    },
];

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                <NavMain items={officeNavItems} label="Escritório" />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
