import React from 'react';
import { useForm } from '@inertiajs/react';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/Components/UI/Dialog';
import { Button } from '@/Components/UI/Button';

export function ModalAndamento({ open, setOpen, processId }) {
    const { data, setData, post, processing, errors } = useForm({
        process_id: processId,
        type: 'peticao',
        title: '',
        description: '',
        event_date: new Date().toISOString().split('T')[0],
        generates_deadline: false,
        deadline_date: '',
        creates_calendar_event: false,
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('process-events.store'), {
            onSuccess: () => setOpen(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogContent className="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Registrar Andamento</DialogTitle>
                </DialogHeader>
                <form onSubmit={submit} className="space-y-4">
                    <div className="grid grid-cols-2 gap-4">
                        <div className="space-y-2">
                            <label className="text-xs font-bold uppercase text-slate-500">Tipo</label>
                            <select
                                className="w-full rounded-md border-slate-200 text-sm"
                                value={data.type}
                                onChange={e => setData('type', e.target.value)}
                            >
                                <option value="peticao">Petição</option>
                                <option value="audiencia">Audiência</option>
                                <option value="despacho">Despacho</option>
                                <option value="sentenca">Sentença</option>
                            </select>
                        </div>
                        <div className="space-y-2">
                            <label className="text-xs font-bold uppercase text-slate-500">Data</label>
                            <input
                                type="date"
                                className="w-full rounded-md border-slate-200 text-sm"
                                value={data.event_date}
                                onChange={e => setData('event_date', e.target.value)}
                            />
                        </div>
                    </div>

                    <div className="space-y-2">
                        <label className="text-xs font-bold uppercase text-slate-500">Título</label>
                        <input
                            type="text"
                            className="w-full rounded-md border-slate-200 text-sm"
                            value={data.title}
                            onChange={e => setData('title', e.target.value)}
                            placeholder="Ex: Protocolo de Réplica"
                        />
                    </div>

                    <div className="space-y-2">
                        <label className="text-xs font-bold uppercase text-slate-500">Descrição</label>
                        <textarea
                            className="w-full rounded-md border-slate-200 text-sm"
                            rows={4}
                            value={data.description}
                            onChange={e => setData('description', e.target.value)}
                        />
                    </div>

                    <div className="flex items-center gap-6 p-4 bg-slate-50 rounded-lg">
                        <label className="flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                checked={data.generates_deadline}
                                onChange={e => setData('generates_deadline', e.target.checked)}
                                className="rounded border-slate-300 text-primary focus:ring-primary"
                            />
                            <span className="text-sm font-medium text-slate-700">Gera prazo?</span>
                        </label>
                        {data.generates_deadline && (
                            <input
                                type="date"
                                className="rounded-md border-slate-200 text-sm"
                                value={data.deadline_date}
                                onChange={e => setData('deadline_date', e.target.value)}
                            />
                        )}
                    </div>

                    <div className="flex justify-end gap-3 pt-4">
                        <Button type="button" variant="outline" onClick={() => setOpen(false)}>Cancelar</Button>
                        <Button type="submit" disabled={processing}>Salvar Andamento</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
