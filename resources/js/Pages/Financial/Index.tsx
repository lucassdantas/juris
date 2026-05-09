import React from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { Head } from '@inertiajs/react';
import { ArrowUpCircle, ArrowDownCircle, AlertCircle } from 'lucide-react';

const formatMoney = (val) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(val / 100);

export default function Index({ entries, stats }) {
    return (
        <AppLayout title="Financeiro">
            <div className="space-y-8">
                <div>
                    <h2 className="text-2xl font-bold text-slate-900">Financeiro</h2>
                    <p className="text-slate-500">Controle de receitas e despesas do escritório.</p>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div className="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                        <div className="flex items-center gap-4">
                            <div className="p-3 bg-emerald-100 text-emerald-600 rounded-lg">
                                <ArrowUpCircle className="w-6 h-6" />
                            </div>
                            <div>
                                <p className="text-xs font-bold text-slate-500 uppercase">A Receber</p>
                                <h3 className="text-2xl font-bold text-slate-900">{formatMoney(stats.receivable)}</h3>
                            </div>
                        </div>
                    </div>
                    <div className="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                        <div className="flex items-center gap-4">
                            <div className="p-3 bg-blue-100 text-blue-600 rounded-lg">
                                <ArrowUpCircle className="w-6 h-6" />
                            </div>
                            <div>
                                <p className="text-xs font-bold text-slate-500 uppercase">Recebido</p>
                                <h3 className="text-2xl font-bold text-slate-900">{formatMoney(stats.received)}</h3>
                            </div>
                        </div>
                    </div>
                    <div className="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                        <div className="flex items-center gap-4">
                            <div className="p-3 bg-red-100 text-red-600 rounded-lg">
                                <AlertCircle className="w-6 h-6" />
                            </div>
                            <div>
                                <p className="text-xs font-bold text-slate-500 uppercase">Em Atraso</p>
                                <h3 className="text-2xl font-bold text-slate-900">{formatMoney(stats.overdue)}</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
                    <table className="w-full text-left border-collapse">
                        <thead>
                            <tr className="bg-slate-50">
                                <th className="px-6 py-3 text-xs font-bold text-slate-500 uppercase">Vencimento</th>
                                <th className="px-6 py-3 text-xs font-bold text-slate-500 uppercase">Descrição</th>
                                <th className="px-6 py-3 text-xs font-bold text-slate-500 uppercase">Processo</th>
                                <th className="px-6 py-3 text-xs font-bold text-slate-500 uppercase">Valor</th>
                                <th className="px-6 py-3 text-xs font-bold text-slate-500 uppercase">Status</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {entries.data.map(entry => (
                                <tr key={entry.id} className="hover:bg-slate-50">
                                    <td className="px-6 py-4 text-sm text-slate-600">{entry.due_date}</td>
                                    <td className="px-6 py-4 text-sm font-medium text-slate-900">{entry.description}</td>
                                    <td className="px-6 py-4 text-sm text-slate-500 font-mono">{entry.process?.number}</td>
                                    <td className="px-6 py-4 text-sm font-bold text-slate-900">{formatMoney(entry.amount)}</td>
                                    <td className="px-6 py-4">
                                        <span className={}>
                                            {entry.status}
                                        </span>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AppLayout>
    );
}
