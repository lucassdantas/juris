<?php

namespace App\Enums;

/**
 * Unlike the financeiro's PaymentStatus, this one IS a stored column on
 * purpose: a job's progress is a fact that happens once (queued → processing
 * → ready|failed), not something derivable from "now" the way a due date is.
 */
enum WorkspaceExportStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Ready = 'ready';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Na fila',
            self::Processing => 'Gerando',
            self::Ready => 'Pronta',
            self::Failed => 'Falhou',
        };
    }
}
