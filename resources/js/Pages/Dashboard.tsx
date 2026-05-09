import AppLayout from '@/Layouts/AppLayout';
import { Head } from '@inertiajs/react';
import { PriorityHigh, FolderShared, AccountBalanceWallet, Schedule, TrendingUp, CheckCircle, MoreVert, Chat } from 'lucide-react';

const StatCard = ({ title, value, subtitle, icon: Icon, color, trend }) => (
    <div className={`bg-white border border-slate-200 p-6 rounded-xl relative overflow-hidden group hover:border-\${color} transition-colors`}>
        <div className="flex justify-between items-start mb-4">
            <div className={`w-12 h-12 bg-\${color}/10 rounded-lg flex items-center justify-center text-\${color}`}>
                <Icon className="w-6 h-6" />
            </div>
            {trend && <span className={`text-[10px] font-bold uppercase tracking-widest text-\${color} bg-\${color}/10 px-2 py-1 rounded`}>{trend}</span>}
        </div>
        <p className="font-label-caps text-slate-500 uppercase">{title}</p>
        <h3 className="text-3xl font-bold text-slate-900 mt-1">{value}</h3>
        <p className="text-xs text-slate-500 mt-2 flex items-center gap-1">
            <Schedule className="w-3 h-3" />
            {subtitle}
        </p>
        <div className={`absolute bottom-0 left-0 w-full h-1 bg-\${color}`}></div>
    </div>
);

export default function Dashboard() {
    return (
        <AppLayout title="Dashboard">
            <div className="space-y-8">
                <section>
                    <div className="flex items-end justify-between mb-4">
                        <div>
                            <h2 className="font-h2 text-h2 text-slate-900">Visão Geral</h2>
                            <p className="text-body-sm text-slate-500">Métricas principais para hoje.</p>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div className="bg-white border border-slate-200 p-6 rounded-xl relative overflow-hidden group hover:border-error transition-colors">
                            <div className="flex justify-between items-start mb-4">
                                <div className="w-12 h-12 bg-error-container rounded-lg flex items-center justify-center text-error">
                                    <PriorityHigh className="w-6 h-6" />
                                </div>
                                <span className="text-[10px] font-bold uppercase tracking-widest text-error bg-error/10 px-2 py-1 rounded">Urgente</span>
                            </div>
                            <p className="font-label-caps text-slate-500 uppercase">Prazos Críticos</p>
                            <h3 className="text-3xl font-bold text-slate-900 mt-1">04</h3>
                            <p className="text-xs text-slate-500 mt-2 flex items-center gap-1">
                                <Schedule className="w-3 h-3" />
                                Vencendo nas próximas 24h
                            </p>
                            <div className="absolute bottom-0 left-0 w-full h-1 bg-error"></div>
                        </div>

                        <div className="bg-white border border-slate-200 p-6 rounded-xl hover:border-primary transition-colors">
                            <div className="flex justify-between items-start mb-4">
                                <div className="w-12 h-12 bg-primary-fixed rounded-lg flex items-center justify-center text-on-primary-fixed">
                                    <FolderShared className="w-6 h-6" />
                                </div>
                                <span className="text-[10px] font-bold uppercase tracking-widest text-on-primary-fixed bg-primary-fixed px-2 py-1 rounded">+2 esta semana</span>
                            </div>
                            <p className="font-label-caps text-slate-500 uppercase">Total de Processos</p>
                            <h3 className="text-3xl font-bold text-slate-900 mt-1">128</h3>
                            <p className="text-xs text-slate-500 mt-2 flex items-center gap-1">
                                <TrendingUp className="w-3 h-3" />
                                Crescimento de 8% vs mês anterior
                            </p>
                        </div>

                        <div className="bg-white border border-slate-200 p-6 rounded-xl hover:border-secondary transition-colors">
                            <div className="flex justify-between items-start mb-4">
                                <div className="w-12 h-12 bg-secondary-container rounded-lg flex items-center justify-center text-on-secondary-container">
                                    <AccountBalanceWallet className="w-6 h-6" />
                                </div>
                                <span className="text-[10px] font-bold uppercase tracking-widest text-on-secondary-container bg-secondary-container/50 px-2 py-1 rounded">A Receber</span>
                            </div>
                            <p className="font-label-caps text-slate-500 uppercase">Resumo Financeiro</p>
                            <h3 className="text-3xl font-bold text-slate-900 mt-1">R$ 42.850</h3>
                            <p className="text-xs text-slate-500 mt-2 flex items-center gap-1">
                                <CheckCircle className="w-3 h-3" />
                                12 faturas pendentes de liquidação
                            </p>
                        </div>
                    </div>
                </section>

                <div className="bg-white border border-slate-200 rounded-xl overflow-hidden">
                    <div className="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h3 className="font-h3 text-h3 text-slate-900">Prazos & Tarefas</h3>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left border-collapse">
                            <thead>
                                <tr className="bg-slate-50/50">
                                    <th className="px-6 py-3 font-label-caps text-slate-500 border-b border-slate-100">Número do Processo</th>
                                    <th className="px-6 py-3 font-label-caps text-slate-500 border-b border-slate-100">Partes</th>
                                    <th className="px-6 py-3 font-label-caps text-slate-500 border-b border-slate-100">Ação</th>
                                    <th className="px-6 py-3 font-label-caps text-slate-500 border-b border-slate-100">Tempo Restante</th>
                                    <th className="px-6 py-3 font-label-caps text-slate-500 border-b border-slate-100"></th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-50">
                                <tr className="hover:bg-slate-50/80 transition-colors group">
                                    <td className="px-6 py-4 font-mono text-xs font-bold text-on-primary-fixed">5001234-56.2023.8.19.0001</td>
                                    <td className="px-6 py-4">
                                        <div className="flex flex-col">
                                            <span className="text-sm font-semibold text-slate-900">Construtora Delta S.A.</span>
                                            <span className="text-[11px] text-slate-400">vs. Ricardo Fontes</span>
                                        </div>
                                    </td>
                                    <td className="px-6 py-4 text-sm text-slate-600">Petição Intercorrida</td>
                                    <td className="px-6 py-4">
                                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-error-container text-error">
                                            Vence hoje
                                        </span>
                                    </td>
                                    <td className="px-6 py-4 text-right">
                                        <button className="opacity-0 group-hover:opacity-100 p-1 text-slate-400 hover:text-slate-900 transition-all">
                                            <MoreVert className="w-4 h-4" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
