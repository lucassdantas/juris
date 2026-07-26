import { CalendarClock, LoaderCircle } from 'lucide-react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { postJson } from '@/lib/http';
import { DeadlineComputation, DeadlineStartRule } from '@/types/calendar';

interface DeadlineWizardProps {
    /** Called with the calculated 'Y-m-d' when the lawyer accepts the result. */
    onApply: (date: string) => void;
}

const RULES: { value: DeadlineStartRule; label: string; hint: string }[] = [
    {
        value: 'intimation',
        label: 'Intimação / publicação',
        hint: 'A contagem começa no primeiro dia útil seguinte a esta data.',
    },
    {
        value: 'dje_availability',
        label: 'Disponibilização no DJe',
        hint: 'A publicação é o primeiro dia útil seguinte (art. 224 §2º); a contagem começa no dia útil seguinte a ela.',
    },
];

function fullDate(iso: string): string {
    return new Date(`${iso}T00:00:00`).toLocaleDateString('pt-BR', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
}

function shortDate(iso: string): string {
    return new Date(`${iso}T00:00:00`).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit' });
}

/**
 * Counts a procedural deadline in business days (CPC art. 219) and offers the
 * resulting date to the event form.
 *
 * It never fills the date by itself: the lawyer sees the whole reasoning —
 * publicação, início da contagem, every skipped day and why — and presses
 * "Usar esta data". A calculated deadline is a suggestion he confirms, which
 * is the real protection against a holiday missing from the table.
 */
export function DeadlineWizard({ onApply }: DeadlineWizardProps) {
    const [reference, setReference] = useState('');
    const [days, setDays] = useState('15');
    const [rule, setRule] = useState<DeadlineStartRule>('intimation');
    const [doubled, setDoubled] = useState(false);
    const [result, setResult] = useState<DeadlineComputation | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [calculating, setCalculating] = useState(false);

    const calculate = async () => {
        setCalculating(true);
        setError(null);
        setResult(null);

        try {
            setResult(
                await postJson<DeadlineComputation>(route('deadlines.calculate'), {
                    reference_date: reference,
                    days: Number(days),
                    rule,
                    doubled,
                }),
            );
        } catch {
            setError('Não foi possível calcular. Confira a data e a quantidade de dias úteis.');
        } finally {
            setCalculating(false);
        }
    };

    const selectedRule = RULES.find((option) => option.value === rule);

    return (
        <div className="border-border grid gap-4 rounded-lg border border-dashed p-4">
            <div className="flex items-center gap-2">
                <CalendarClock className="text-muted-foreground h-4 w-4" />
                <span className="text-sm font-medium">Calcular em dias úteis</span>
            </div>

            <div className="grid gap-2">
                <Label htmlFor="wizard-rule">A data que vou informar é de</Label>
                <Select value={rule} onValueChange={(value) => setRule(value as DeadlineStartRule)} disabled={calculating}>
                    <SelectTrigger id="wizard-rule">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {RULES.map((option) => (
                            <SelectItem key={option.value} value={option.value}>
                                {option.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <p className="text-muted-foreground text-xs">{selectedRule?.hint}</p>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
                <div className="grid gap-2">
                    <Label htmlFor="wizard-reference">Data</Label>
                    <Input
                        id="wizard-reference"
                        type="date"
                        value={reference}
                        onChange={(e) => setReference(e.target.value)}
                        disabled={calculating}
                    />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="wizard-days">Prazo (dias úteis)</Label>
                    <Input
                        id="wizard-days"
                        type="number"
                        min={1}
                        max={365}
                        value={days}
                        onChange={(e) => setDays(e.target.value)}
                        disabled={calculating}
                    />
                </div>
            </div>

            <div className="flex items-start gap-2">
                <Checkbox
                    id="wizard-doubled"
                    checked={doubled}
                    onCheckedChange={(checked) => setDoubled(checked === true)}
                    disabled={calculating}
                />
                <Label htmlFor="wizard-doubled" className="text-sm leading-tight font-normal">
                    Prazo em dobro
                    <span className="text-muted-foreground block">Fazenda Pública, Defensoria ou litisconsortes (arts. 183, 186 e 229).</span>
                </Label>
            </div>

            <div>
                <Button type="button" variant="outline" onClick={calculate} disabled={calculating || reference === ''}>
                    {calculating && <LoaderCircle className="h-4 w-4 animate-spin" />}
                    Calcular
                </Button>
            </div>

            {error && <p className="text-deadline-danger text-sm">{error}</p>}

            {result && (
                <div className="bg-muted/40 grid gap-3 rounded-md p-3">
                    <div>
                        <span className="text-muted-foreground text-xs">Vencimento</span>
                        <p className="font-serif text-xl">{fullDate(result.due_on)}</p>
                    </div>

                    <dl className="grid gap-1 text-xs">
                        {result.rule === 'dje_availability' && (
                            <div className="flex gap-2">
                                <dt className="text-muted-foreground">Publicação:</dt>
                                <dd className="font-mono">{shortDate(result.publication_date)}</dd>
                            </div>
                        )}
                        <div className="flex gap-2">
                            <dt className="text-muted-foreground">Início da contagem:</dt>
                            <dd className="font-mono">{shortDate(result.counting_starts_on)}</dd>
                        </div>
                        <div className="flex gap-2">
                            <dt className="text-muted-foreground">Dias úteis contados:</dt>
                            <dd className="font-mono">
                                {result.effective_days}
                                {result.doubled && ` (${result.requested_days} em dobro)`}
                            </dd>
                        </div>
                    </dl>

                    {result.skipped.length > 0 && (
                        <details className="text-xs">
                            <summary className="text-muted-foreground cursor-pointer">
                                {result.skipped.length} {result.skipped.length === 1 ? 'dia pulado' : 'dias pulados'} — confira
                            </summary>
                            <ul className="mt-2 space-y-0.5">
                                {result.skipped.map((day) => (
                                    <li key={day.date} className="flex gap-2">
                                        <span className="font-mono">{shortDate(day.date)}</span>
                                        <span className="text-muted-foreground">{day.reason}</span>
                                    </li>
                                ))}
                            </ul>
                        </details>
                    )}

                    <div>
                        <Button type="button" size="sm" onClick={() => onApply(result.due_on)}>
                            Usar esta data
                        </Button>
                    </div>
                </div>
            )}
        </div>
    );
}
