import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler, useEffect } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Document, DocumentCaseOption } from '@/types/document';

interface UseTemplateDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    template: Document | null;
    cases: DocumentCaseOption[];
}

/** Copies a template into a case as a new document — the file is duplicated,
 *  so working on the copy never touches the template. */
export function UseTemplateDialog({ open, onOpenChange, template, cases }: UseTemplateDialogProps) {
    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        legal_case_id: '',
        title: '',
    });

    useEffect(() => {
        if (open) {
            reset();
            clearErrors();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, template?.uuid]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        if (!template) {
            return;
        }

        post(route('documents.use-template', template.uuid), { onSuccess: () => onOpenChange(false) });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle className="font-serif text-2xl">Usar modelo</DialogTitle>
                    <DialogDescription>
                        Uma cópia de “{template?.title}” será criada no processo escolhido. O modelo original não muda.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={submit} className="grid gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="template-case">Processo</Label>
                        <Select value={data.legal_case_id} onValueChange={(value) => setData('legal_case_id', value)} disabled={processing}>
                            <SelectTrigger id="template-case">
                                <SelectValue placeholder="Escolha o processo" />
                            </SelectTrigger>
                            <SelectContent>
                                {cases.map((option) => (
                                    <SelectItem key={option.id} value={String(option.id)}>
                                        {option.title}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={errors.legal_case_id} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="template-title">
                            Nome da cópia <span className="text-muted-foreground">(opcional)</span>
                        </Label>
                        <Input
                            id="template-title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder={template?.title ?? ''}
                            disabled={processing}
                        />
                        <InputError message={errors.title} />
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={() => onOpenChange(false)} disabled={processing}>
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing || data.legal_case_id === ''}>
                            {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                            Copiar para o processo
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
