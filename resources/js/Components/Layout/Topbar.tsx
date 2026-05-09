import React from 'react';
import { Search, Bell, HelpCircle, Bot } from 'lucide-react';

export default function Topbar({ onSearchClick }) {
    return (
        <header className="sticky top-0 z-40 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between px-8 py-3 w-full">
            <div className="flex items-center gap-4 flex-1">
                <div className="relative w-full max-w-xs" onClick={onSearchClick}>
                    <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 w-4 h-4" />
                    <div
                        className="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-400 cursor-text select-none"
                    >
                        Buscar... (Cmd+K)
                    </div>
                </div>
            </div>

            <div className="flex items-center gap-1">
                <button className="p-2 text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-full transition-colors" title="Assistente IA">
                    <Bot className="w-5 h-5" />
                </button>
                <button className="p-2 text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-full transition-colors relative" title="Notificações">
                    <Bell className="w-5 h-5" />
                    <span className="absolute top-2 right-2 w-2 h-2 bg-error rounded-full border-2 border-white"></span>
                </button>
                <button className="p-2 text-slate-500 hover:bg-slate-50 dark:hover:bg-slate-800/50 rounded-full transition-colors" title="Ajuda">
                    <HelpCircle className="w-5 h-5" />
                </button>
            </div>
        </header>
    );
}
