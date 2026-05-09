import React, { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import {
    Clock,
    FileText,
    CircleDollarSign,
    Calendar,
    Users,
    Info,
    MoreHorizontal,
    Plus
} from 'lucide-react';
import { cn } from '@/lib/utils';
import { Button } from '@/Components/UI/Button';
import { ModalAndamento } from '@/Components/Processos/ModalAndamento';

export default function Show({ process }) {
    const [activeTab, setActiveTab] = useState('resumo');
    const [modalAndamentoOpen, setModalAndamentoAndamentoOpen] = useState(false);

    const tabs = [
        { id: 'resumo', label: 'Resumo', icon: Info },
        { id: 'timeline', label: 'Linha do Tempo', icon: Clock },
        { id: 'documentos', label: 'Documentos', icon: FileText },
        { id: 'financeiro', label: 'Financeiro', icon: CircleDollarSign },
        { id: 'agenda', label: 'Agenda', icon: Calendar },
        { id: 'partes', label: 'Partes', icon: Users },
    ];

    return (
        <AppLayout title={`Processo ${process.number}`}>
            <div className="space-y-6">
                {/* Header do Processo */}
                <div className="flex items-start justify-between bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                    <div className="space-y-1">
                        <div className="flex items-center gap-3">
                            <h2 className="text-2xl font-bold text-slate-900 font-mono">{process.number}</h2>
                            <span className={cn(
                                "px-2.5 py-0.5 rounded-full text-xs font-bold uppercase",
                                process.urgency_level === 'critico' ? "bg-error-container text-error" : "bg-slate-100 text-slate-600"
                            )}>
                                {process.status}
                            </span>
                        </div>
                        <p className="text-slate-500 uppercase text-xs font-semibold tracking-wider">
                            {process.type} • {process.court?.name || 'Fórum não definido'}
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Button variant="outline" size="sm">Editar</Button>
                        <Button variant="outline" size="icon"><MoreHorizontal className="w-4 h-4" /></Button>
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-4 gap-6">
                    {/* Sidebar de Informações Rápidas */}
                    <div className="lg:col-span-1 space-y-6">
                        <div className="bg-white border border-slate-200 rounded-xl p-6 space-y-4 shadow-sm">
                            <h4 className="font-bold text-slate-900 text-sm uppercase tracking-wider">Dados Chave</h4>
                            <div className="space-y-3">
                                <div>
                                    <p className="text-[10px] font-bold text-slate-400 uppercase">Responsável</p>
                                    <p className="text-sm font-medium text-slate-700">{process.responsible_user?.name}</p>
                                </div>
                                <div>
                                    <p className="text-[10px] font-bold text-slate-400 uppercase">Valor da Causa</p>
                                    <p className="text-sm font-medium text-slate-700">
                                        {new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format((process.action_value || 0) / 100)}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-[10px] font-bold text-slate-400 uppercase">Próximo Prazo</p>
                                    <p className="text-sm font-medium text-error">{process.deadline_date || 'Sem prazo'}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Área de Conteúdo / Abas */}
                    <div className="lg:col-span-3 space-y-6">
                        <div className="flex items-center gap-1 bg-slate-100 p-1 rounded-lg w-fit">
                            {tabs.map((tab) => (
                                <button
                                    key={tab.id}
                                    onClick={() => setActiveTab(tab.id)}
                                    className={cn(
                                        "flex items-center gap-2 px-4 py-2 rounded-md text-sm font-medium transition-all",
                                        activeTab === tab.id
                                            ? "bg-white text-slate-900 shadow-sm"
                                            : "text-slate-500 hover:text-slate-700 hover:bg-white/50"
                                    )}
                                >
                                    <tab.icon className="w-4 h-4" />
                                    {tab.label}
                                </button>
                            ))}
                        </div>

                        <div className="bg-white border border-slate-200 rounded-xl p-8 min-h-[400px] shadow-sm">
                            {activeTab === 'resumo' && (
                                <div className="space-y-6">
                                    <h3 className="text-lg font-bold text-slate-900">Resumo do Processo</h3>
                                    <p className="text-slate-600 leading-relaxed">
                                        {process.description || 'Nenhuma descrição fornecida para este processo.'}
                                    </p>
                                </div>
                            )}

                            {activeTab === 'timeline' && (
                                <div className="space-y-6">
                                    <div className="flex items-center justify-between">
                                        <h3 className="text-lg font-bold text-slate-900">Andamentos</h3>
                                        <Button size="sm" className="bg-on-primary-fixed" onClick={() => setModalAndamentoAndamentoOpen(true)}>
                                            <Plus className="w-4 h-4 mr-2" />
                                            Registrar Andamento
                                        </Button>
                                    </div>

                                    <div className="space-y-4">
                                        {process.events?.length > 0 ? (
                                            process.events.map(event => (
                                                <div key={event.id} className="flex gap-4 p-4 rounded-lg border border-slate-100 hover:bg-slate-50 transition-colors">
                                                    <div className="flex flex-col items-center gap-2">
                                                        <div className="w-2 h-2 rounded-full bg-primary mt-2" />
                                                        <div className="w-px flex-1 bg-slate-200" />
                                                    </div>
                                                    <div className="flex-1 space-y-1">
                                                        <div className="flex items-center justify-between">
                                                            <h4 className="text-sm font-bold text-slate-900">{event.title}</h4>
                                                            <span className="text-[10px] font-bold text-slate-400 uppercase">{event.event_date}</span>
                                                        </div>
                                                        <p className="text-sm text-slate-600">{event.description}</p>
                                                        <span className="inline-block px-2 py-0.5 bg-slate-100 text-[10px] font-bold text-slate-500 rounded uppercase">
                                                            {event.type}
                                                        </span>
                                                    </div>
                                                </div>
                                            ))
                                        ) : (
                                            <div className="py-12 text-center text-slate-400">
                                                Nenhum andamento registrado até o momento.
                                            </div>
                                        )}
                                    </div>
                                </div>
                            )}

                            {/* Outras abas seguiriam o mesmo padrão */}
                            {['documentos', 'financeiro', 'agenda', 'partes'].includes(activeTab) && (
                                <div className="py-12 text-center text-slate-400">
                                    Conteúdo da aba {activeTab} em desenvolvimento...
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>

            <ModalAndamento
                open={modalAndamentoOpen}
                setOpen={setModalAndamentoAndamentoOpen}
                processId={process.id}
            />
        </AppLayout>
    );
}
