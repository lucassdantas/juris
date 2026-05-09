import React from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { MoreVertical, Filter, Download, Plus } from 'lucide-react';
import { Button } from '@/Components/UI/Button';
import { cn } from '@/lib/utils';

export default function Index({ processes, filters }) {
    const onSearch = (e) => {
        router.get(route('processos.index'), { ...filters, search: e.target.value }, { preserveState: true });
    };

    return (
        <AppLayout title="Processos">
            <div className="space-y-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h2 className="font-h2 text-h2 text-slate-900">Processos</h2>
                        <p className="text-body-sm text-slate-500">Gerencie todos os processos do seu escritório.</p>
                    </div>
                    <div className="flex gap-2">
                        <Button variant="outline" size="sm">
                            <Download className="w-4 h-4 mr-2" />
                            Exportar
                        </Button>
                        <Link href={route('processos.create')}>
                            <Button size="sm" className="bg-on-primary-fixed">
                                <Plus className="w-4 h-4 mr-2" />
                                Novo Processo
                            </Button>
                        </Link>
                    </div>
                </div>

                <div className="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
                    <div className="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                        <div className="relative w-full max-w-sm">
                            <input
                                type="text"
                                placeholder="Buscar por número ou parte..."
                                className="w-full pl-4 pr-4 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:ring-2 focus:ring-primary/20 transition-all"
                                defaultValue={filters.search}
                                onBlur={onSearch}
                            />
                        </div>
                        <Button variant="outline" size="sm">
                            <Filter className="w-4 h-4 mr-2" />
                            Filtros
                        </Button>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left border-collapse">
                            <thead>
                                <tr className="bg-slate-50/50">
                                    <th className="px-6 py-3 font-label-caps text-slate-500 border-b border-slate-100">Número do Processo</th>
                                    <th className="px-6 py-3 font-label-caps text-slate-500 border-b border-slate-100">Tipo / Categoria</th>
                                    <th className="px-6 py-3 font-label-caps text-slate-500 border-b border-slate-100">Status</th>
                                    <th className="px-6 py-3 font-label-caps text-slate-500 border-b border-slate-100">Urgência</th>
                                    <th className="px-6 py-3 border-b border-slate-100"></th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {processes.data.map((process) => (
                                    <tr key={process.id} className="hover:bg-slate-50/80 transition-colors group">
                                        <td className="px-6 py-4">
                                            <Link href={route('processos.show', process.id)} className="font-mono text-sm font-bold text-on-primary-fixed hover:underline">
                                                {process.number}
                                            </Link>
                                        </td>
                                        <td className="px-6 py-4">
                                            <div className="flex flex-col">
                                                <span className="text-sm font-medium text-slate-900 uppercase">{process.type}</span>
                                                <span className="text-xs text-slate-500">{process.category?.name || 'Sem categoria'}</span>
                                            </div>
                                        </td>
                                        <td className="px-6 py-4">
                                            <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600 uppercase">
                                                {process.status}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4">
                                            <span className={cn(
                                                "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold uppercase",
                                                process.urgency_level === 'critico' ? "bg-error-container text-error" :
                                                process.urgency_level === 'atencao' ? "bg-tertiary-fixed text-on-tertiary-fixed-variant" :
                                                "bg-secondary-fixed text-on-secondary-fixed-variant"
                                            )}>
                                                {process.urgency_level}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-right">
                                            <button className="p-1 text-slate-400 hover:text-slate-900 transition-all">
                                                <MoreVertical className="w-4 h-4" />
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
