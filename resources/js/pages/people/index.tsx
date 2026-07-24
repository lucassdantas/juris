import { Head, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';

import { PersonCard } from '@/components/people/person-card';
import { PersonFormDialog } from '@/components/people/person-form-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Paginated, Person, PersonTypeOption } from '@/types/person';

interface PeopleIndexProps {
    people: Paginated<Person>;
    filters: { busca: string | null };
    types: PersonTypeOption[];
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Pessoas', href: '/pessoas' }];

/**
 * Laravel ships pagination labels containing HTML entities. Rendering them as
 * text (never as markup) keeps the list free of an injection vector.
 */
function paginationLabel(label: string): string {
    return label.replace('&laquo;', '‹').replace('&raquo;', '›').replace(/Previous|Next/, '').trim();
}

export default function PeopleIndex({ people, filters, types }: PeopleIndexProps) {
    const [search, setSearch] = useState(filters.busca ?? '');
    const [editing, setEditing] = useState<Person | null>(null);
    const [dialogOpen, setDialogOpen] = useState(false);

    const submitSearch = (event: React.FormEvent) => {
        event.preventDefault();
        router.get(route('people.index'), { busca: search }, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        setDialogOpen(true);
    };

    const openEdit = (person: Person) => {
        setEditing(person);
        setDialogOpen(true);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pessoas" />

            <div className="flex flex-1 flex-col gap-6 p-4">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="font-serif text-3xl font-semibold">Pessoas</h1>
                        <p className="text-muted-foreground text-sm">
                            {people.meta.total} {people.meta.total === 1 ? 'cadastro' : 'cadastros'} neste escritório
                        </p>
                    </div>

                    <div className="flex gap-2">
                        <form onSubmit={submitSearch} className="relative">
                            <Search className="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Nome, CPF ou CNPJ…"
                                className="pl-9 sm:w-64"
                                aria-label="Buscar pessoas"
                            />
                        </form>
                        <Button onClick={openCreate}>
                            <Plus className="size-4" />
                            Nova pessoa
                        </Button>
                    </div>
                </header>

                {people.data.length === 0 ? (
                    <div className="border-border text-muted-foreground rounded-xl border border-dashed p-12 text-center">
                        <p>{filters.busca ? 'Nenhuma pessoa encontrada para esta busca.' : 'Nenhuma pessoa cadastrada ainda.'}</p>
                        {!filters.busca && (
                            <Button variant="ghost" onClick={openCreate} className="mt-2">
                                Cadastrar a primeira
                            </Button>
                        )}
                    </div>
                ) : (
                    <div className="grid gap-3">
                        {people.data.map((person) => (
                            <PersonCard key={person.uuid} person={person} onEdit={openEdit} />
                        ))}
                    </div>
                )}

                {people.meta.last_page > 1 && (
                    <nav className="flex flex-wrap gap-1" aria-label="Paginação">
                        {people.links.map((link, index) => (
                            <Button
                                key={index}
                                variant={link.active ? 'default' : 'ghost'}
                                size="sm"
                                disabled={!link.url}
                                onClick={() => link.url && router.visit(link.url, { preserveState: true })}
                            >
                                {paginationLabel(link.label)}
                            </Button>
                        ))}
                    </nav>
                )}
            </div>

            <PersonFormDialog open={dialogOpen} onOpenChange={setDialogOpen} types={types} person={editing} />
        </AppLayout>
    );
}
