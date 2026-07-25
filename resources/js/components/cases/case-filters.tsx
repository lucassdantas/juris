import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { LegalCaseFormOptions } from '@/types/legal-case';

export interface CaseFilterValues {
    status: string;
    area: string;
    phase: string;
    responsible_id: string;
}

interface CaseFiltersProps {
    options: LegalCaseFormOptions;
    values: CaseFilterValues;
    onChange: (values: CaseFilterValues) => void;
}

/** Painel lateral de filtros (design 2b). */
export function CaseFilters({ options, values, onChange }: CaseFiltersProps) {
    const set = (key: keyof CaseFilterValues, value: string) => onChange({ ...values, [key]: value === 'all' ? '' : value });
    const hasFilters = Boolean(values.status || values.area || values.phase || values.responsible_id);

    return (
        <aside className="border-border bg-card flex w-full flex-col gap-4 rounded-xl border p-4 sm:w-64">
            <div className="flex items-center justify-between">
                <h2 className="text-sm font-semibold">Filtros</h2>
                {hasFilters && (
                    <Button variant="ghost" size="sm" onClick={() => onChange({ status: '', area: '', phase: '', responsible_id: '' })}>
                        Limpar
                    </Button>
                )}
            </div>

            <div className="grid gap-2">
                <span className="text-muted-foreground text-xs font-medium">Status</span>
                <Select value={values.status || 'all'} onValueChange={(v) => set('status', v)}>
                    <SelectTrigger>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Todos</SelectItem>
                        {options.statuses.map((s) => (
                            <SelectItem key={s.value} value={s.value}>
                                {s.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <div className="grid gap-2">
                <span className="text-muted-foreground text-xs font-medium">Área</span>
                <Select value={values.area || 'all'} onValueChange={(v) => set('area', v)}>
                    <SelectTrigger>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Todas</SelectItem>
                        {options.areas.map((a) => (
                            <SelectItem key={a.value} value={a.value}>
                                {a.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <div className="grid gap-2">
                <span className="text-muted-foreground text-xs font-medium">Fase</span>
                <Select value={values.phase || 'all'} onValueChange={(v) => set('phase', v)}>
                    <SelectTrigger>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Todas</SelectItem>
                        {options.phases.map((p) => (
                            <SelectItem key={p.value} value={p.value}>
                                {p.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <div className="grid gap-2">
                <span className="text-muted-foreground text-xs font-medium">Responsável</span>
                <Select value={values.responsible_id || 'all'} onValueChange={(v) => set('responsible_id', v)}>
                    <SelectTrigger>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Todos</SelectItem>
                        {options.team_members.map((tm) => (
                            <SelectItem key={tm.id} value={String(tm.id)}>
                                {tm.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>
        </aside>
    );
}
