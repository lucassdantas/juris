import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    LayoutDashboard,
    Gavel,
    Calendar,
    CircleDollarSign,
    Sparkles,
    Settings,
    PlusCircle,
    Scale
} from 'lucide-react';
import { cn } from '@/lib/utils';

export default function Sidebar() {
    const { auth } = usePage().props;
    const currentRoute = route().current();

    const menuItems = [
        { icon: LayoutDashboard, label: 'Dashboard', href: route('dashboard'), active: currentRoute === 'dashboard' },
        { icon: Gavel, label: 'Processos', href: route('processos.index'), active: currentRoute?.startsWith('processos') },
        { icon: Users, label: 'Pessoas', href: route('people.index'), active: currentRoute?.startsWith('people') },
        { icon: Calendar, label: 'Calendário', href: route('calendar.index'), active: currentRoute === 'calendar.index' },
        { icon: FileText, label: 'Documentos', href: route('documents.index'), active: currentRoute === 'documents.index' },
        { icon: CircleDollarSign, label: 'Financeiro', href: route('financial.index'), active: currentRoute === 'financial.index' },
        { icon: Sparkles, label: 'Assistente IA', href: '#', active: false },
    ];

    return (
        <aside className="fixed left-0 top-0 h-full w-64 border-r border-slate-200 bg-slate-50 dark:bg-slate-950 dark:border-slate-800 flex flex-col p-4 space-y-2 z-50">
            <div className="flex items-center gap-3 px-2 py-4 mb-6">
                <div className="w-10 h-10 bg-primary-container rounded flex items-center justify-center text-white">
                    <Scale className="w-6 h-6" />
                </div>
                <div>
                    <h1 className="text-xl font-black text-slate-900 dark:text-white uppercase tracking-wider">Juris</h1>
                    <p className="text-[11px] uppercase tracking-widest text-slate-500 font-bold">Gestão Jurídica</p>
                </div>
            </div>

            <button className="w-full bg-on-primary-fixed text-white font-medium py-3 rounded-lg mb-6 flex items-center justify-center gap-2 hover:opacity-90 transition-all active:scale-95">
                <PlusCircle className="w-4 h-4" />
                Novo Processo
            </button>

            <nav className="flex-1 space-y-1">
                {menuItems.map((item) => (
                    <Link
                        key={item.label}
                        href={item.href}
                        className={cn(
                            "flex items-center gap-3 px-3 py-2.5 rounded transition-all text-[13px]",
                            item.active
                                ? "bg-slate-200/50 dark:bg-slate-800/50 text-slate-900 dark:text-white border-l-2 border-slate-900 dark:border-slate-400 font-medium"
                                : "text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                        )}
                    >
                        <item.icon className="w-5 h-5" />
                        <span>{item.label}</span>
                    </Link>
                ))}
            </nav>

            <div className="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-1">
                <Link
                    href="#"
                    className="flex items-center gap-3 px-3 py-2.5 rounded text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all text-[13px]"
                >
                    <Settings className="w-5 h-5" />
                    <span>Configurações</span>
                </Link>

                <div className="flex items-center gap-3 px-3 py-4 mt-2">
                    <img
                        alt="Perfil"
                        className="w-9 h-9 rounded-full object-cover border border-slate-200"
                        src={auth.user.avatar_path || `https://ui-avatars.com/api/?name=${auth.user.name}`}
                    />
                    <div className="min-w-0">
                        <p className="text-sm font-semibold text-slate-900 dark:text-white truncate">{auth.user.name}</p>
                        <p className="text-[11px] text-slate-500 font-medium truncate uppercase">{auth.user.role?.replace('_', ' ') || 'Usuário'}</p>
                    </div>
                </div>
            </div>
        </aside>
    );
}
