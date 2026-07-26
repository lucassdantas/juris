import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler, useEffect } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { DocumentCaseOption, DocumentUploadRules } from '@/types/document';

interface DocumentUploadDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    cases: DocumentCaseOption[];
    rules: DocumentUploadRules;
    /** Preselects a case (used from the case Hub). */
    defaultCaseId?: number | null;
    /** Hides the case selector where the case is already the context. */
    lockCase?: boolean;
}

const NONE = 'none';

export function DocumentUploadDialog({ open, onOpenChange, cases, rules, defaultCaseId, lockCase }: DocumentUploadDialogProps) {
    const { data, setData, post, processing, errors, reset, clearErrors, progress } = useForm<{
        file: File | null;
        title: string;
        description: string;
        legal_case_id: string;
        is_template: boolean;
    }>({
        file: null,
        title: '',
        description: '',
        legal_case_id: defaultCaseId ? String(defaultCaseId) : '',
        is_template: false,
    });

    useEffect(() => {
        if (open) {
            reset();
            clearErrors();
            setData('legal_case_id', defaultCaseId ? String(defaultCaseId) : '');
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('documents.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        });
    };

    /** Suggests the file name as the title, so the field is rarely typed. */
    const pickFile = (file: File | null) => {
        setData((current) => ({
            ...current,
            file,
            title: current.title === '' && file ? file.name.replace(/\.[^.]+$/, '') : current.title,
        }));
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="font-serif text-2xl">Enviar documento</DialogTitle>
                    <DialogDescription>
                        Até {Math.round(rules.max_kilobytes / 1024)} MB. Aceitos: {rules.extensions.join(', ').toUpperCase()}.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="file">Arquivo</Label>
                        <Input
                            id="file"
                            type="file"
                            accept={rules.extensions.map((extension) => `.${extension}`).join(',')}
                            onChange={(e) => pickFile(e.target.files?.[0] ?? null)}
                            required
                            disabled={processing}
                        />
                        <InputError message={errors.file} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="title">Nome do documento</Label>
                        <Input
                            id="title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder="Ex.: Contrato de honorários"
                            required
                            disabled={processing}
                        />
                        <InputError message={errors.title} />
                    </div>

                    {!lockCase && (
                        <div className="grid gap-2">
                            <Label htmlFor="legal_case_id">
                                Processo <span className="text-muted-foreground">(opcional)</span>
                            </Label>
                            <Select
                                value={data.legal_case_id || NONE}
                                onValueChange={(value) => setData('legal_case_id', value === NONE ? '' : value)}
                                disabled={processing}
                            >
                                <SelectTrigger id="legal_case_id">
                                    <SelectValue placeholder="Sem processo" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={NONE}>Sem processo</SelectItem>
                                    {cases.map((option) => (
                                        <SelectItem key={option.id} value={String(option.id)}>
                                            {option.title}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.legal_case_id} />
                        </div>
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="description">
                            Observações <span className="text-muted-foreground">(opcional)</span>
                        </Label>
                        <Input
                            id="description"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            disabled={processing}
                        />
                        <InputError message={errors.description} />
                    </div>

                    {!lockCase && (
                        <div className="flex items-start gap-2">
                            <Checkbox
                                id="is_template"
                                checked={data.is_template}
                                onCheckedChange={(checked) => setData('is_template', checked === true)}
                                disabled={processing}
                            />
                            <Label htmlFor="is_template" className="text-sm leading-tight font-normal">
                                Guardar como modelo
                                <span className="text-muted-foreground block">Modelos ficam na aba própria e podem ser copiados para um processo.</span>
                            </Label>
                        </div>
                    )}

                    {progress && (
                        <div className="bg-muted h-1.5 w-full overflow-hidden rounded-full">
                            <div className="bg-accent h-full transition-all" style={{ width: `${progress.percentage ?? 0}%` }} />
                        </div>
                    )}

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={() => onOpenChange(false)} disabled={processing}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            Enviar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
