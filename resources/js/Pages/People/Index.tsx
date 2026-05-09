import React from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { Button } from '@/Components/UI/Button';
import { User, Mail, Phone, Search } from 'lucide-react';

export default function Index({ people, filters }) {
    const onSearch = (e) => {
        router.get(route('people.index'), { search: e.target.value }, { preserveState: true });
    };

    return (
        <AppLayout title="Pessoas">
            <div className="space-y-6">
                <div className="flex justify-between items-center">
                    <h2 className="text-2xl font-bold text-slate-900">Pessoas</h2>
                    <Button className="bg-on-primary-fixed">Nova Pessoa</Button>
                </div>

                <div className="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
                    <div className="p-4 border-b border-slate-100">
                        <div className="relative max-w-md">
                            <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                            <input
                                type="text"
                                placeholder="Buscar por nome ou documento..."
                                className="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm"
                                defaultValue={filters.search}
                                onBlur={onSearch}
                            />
                        </div>
                    </div>

                    <table className="w-full text-left border-collapse">
                        <thead>
                            <tr className="bg-slate-50">
                                <th className="px-6 py-3 text-xs font-bold text-slate-500 uppercase">Nome</th>
                                <th className="px-6 py-3 text-xs font-bold text-slate-500 uppercase">CPF/CNPJ</th>
                                <th className="px-6 py-3 text-xs font-bold text-slate-500 uppercase">Contato</th>
                                <th className="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {people.data.map(person => (
                                <tr key={person.id} className="hover:bg-slate-50">
                                    <td className="px-6 py-4">
                                        <div className="flex items-center gap-3">
                                            <div className="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center text-primary">
                                                <User className="w-4 h-4" />
                                            </div>
                                            <Link href={route('people.show', person.id)} className="text-sm font-semibold text-slate-900 hover:underline">
                                                {person.name}
                                            </Link>
                                        </div>
                                    </td>
                                    <td className="px-6 py-4 text-sm text-slate-600">{person.cpf_cnpj}</td>
                                    <td className="px-6 py-4 space-y-1">
                                        <div className="flex items-center gap-2 text-xs text-slate-500">
                                            <Mail className="w-3 h-3" /> {person.email || '-'}
                                        </div>
                                        <div className="flex items-center gap-2 text-xs text-slate-500">
                                            <Phone className="w-3 h-3" /> {person.phone || '-'}
                                        </div>
                                    </td>
                                    <td className="px-6 py-4 text-right">
                                        <Button variant="ghost" size="sm">Ver Perfil</Button>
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
