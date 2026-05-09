import React, { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { useForm } from '@inertiajs/react';
import { Button } from '@/Components/UI/Button';
import { cn } from '@/lib/utils';
import { ChevronRight, ChevronLeft, Save } from 'lucide-react';

export default function Create() {
    const [step, setStep] = useState(1);
    const { data, setData, post, processing, errors } = useForm({
        number: '',
        type: 'civil',
        status: 'ativo',
        responsible_user_id: '',
        category_id: '',
        court_id: '',
        description: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('processos.store'));
    };

    return (
        <AppLayout title="Novo Processo">
            <div className="max-w-3xl mx-auto">
                <div className="mb-8">
                    <h2 className="text-2xl font-bold text-slate-900">Novo Processo</h2>
                    <p className="text-slate-500">Preencha os dados abaixo para cadastrar um novo processo.</p>
                </div>

                {/* Stepper */}
                <div className="flex items-center gap-4 mb-8">
                    {[1, 2, 3].map((s) => (
                        <div key={s} className="flex items-center gap-2">
                            <div className={cn(
                                "w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold transition-all",
                                step === s ? "bg-primary text-white" : "bg-slate-200 text-slate-500"
                            )}>
                                {s}
                            </div>
                            <span className={cn(
                                "text-sm font-medium",
                                step === s ? "text-slate-900" : "text-slate-400"
                            )}>
                                {s === 1 ? 'Dados Básicos' : s === 2 ? 'Partes' : 'Prazos'}
                            </span>
                            {s < 3 && <div className="w-12 h-px bg-slate-200 mx-2" />}
                        </div>
                    ))}
                </div>

                <form onSubmit={submit} className="bg-white border border-slate-200 rounded-xl p-8 shadow-sm space-y-6">
                    {step === 1 && (
                        <div className="space-y-6">
                            <div className="grid grid-cols-1 gap-4">
                                <label className="block">
                                    <span className="text-sm font-semibold text-slate-700">Número do Processo</span>
                                    <input
                                        type="text"
                                        className="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-primary focus:ring focus:ring-primary/20"
                                        value={data.number}
                                        onChange={e => setData('number', e.target.value)}
                                        required
                                    />
                                    {errors.number && <span className="text-red-500 text-xs">{errors.number}</span>}
                                </label>
                            </div>

                            <div className="grid grid-cols-2 gap-4">
                                <label className="block">
                                    <span className="text-sm font-semibold text-slate-700">Tipo</span>
                                    <select
                                        className="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-primary focus:ring focus:ring-primary/20"
                                        value={data.type}
                                        onChange={e => setData('type', e.target.value)}
                                    >
                                        <option value="civil">Civil</option>
                                        <option value="criminal">Criminal</option>
                                        <option value="trabalhista">Trabalhista</option>
                                        <option value="tributario">Tributário</option>
                                    </select>
                                </label>
                                <label className="block">
                                    <span className="text-sm font-semibold text-slate-700">Status Inicial</span>
                                    <select
                                        className="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-primary focus:ring focus:ring-primary/20"
                                        value={data.status}
                                        onChange={e => setData('status', e.target.value)}
                                    >
                                        <option value="ativo">Ativo</option>
                                        <option value="suspenso">Suspenso</option>
                                    </select>
                                </label>
                            </div>
                        </div>
                    )}

                    {step === 2 && (
                        <div className="py-12 text-center text-slate-400">
                            Aqui será implementada a busca de partes (Pessoas)...
                        </div>
                    )}

                    {step === 3 && (
                        <div className="py-12 text-center text-slate-400">
                            Aqui serão configurados os prazos e agenda...
                        </div>
                    )}

                    <div className="flex justify-between pt-6 border-t border-slate-100">
                        {step > 1 ? (
                            <Button type="button" variant="outline" onClick={() => setStep(step - 1)}>
                                <ChevronLeft className="w-4 h-4 mr-2" />
                                Voltar
                            </Button>
                        ) : <div />}

                        {step < 3 ? (
                            <Button type="button" onClick={() => setStep(step + 1)}>
                                Próximo
                                <ChevronRight className="w-4 h-4 ml-2" />
                            </Button>
                        ) : (
                            <Button type="submit" disabled={processing} className="bg-on-primary-fixed">
                                <Save className="w-4 h-4 mr-2" />
                                Salvar Processo
                            </Button>
                        )}
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
