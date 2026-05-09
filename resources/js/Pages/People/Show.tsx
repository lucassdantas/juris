import React from 'react';
import AppLayout from '@/Layouts/AppLayout';

export default function Show({ person }) {
    return (
        <AppLayout title={person.name}>
            <div className="space-y-6">
                <div className="bg-white p-8 rounded-xl border border-slate-200 shadow-sm">
                    <h2 className="text-3xl font-bold text-slate-900">{person.name}</h2>
                    <p className="text-slate-500">{person.cpf_cnpj} • {person.type.toUpperCase()}</p>
                </div>
            </div>
        </AppLayout>
    );
}
