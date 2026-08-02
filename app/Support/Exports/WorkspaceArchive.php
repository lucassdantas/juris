<?php

namespace App\Support\Exports;

use App\Models\CalendarEvent;
use App\Models\CaseMovement;
use App\Models\Document;
use App\Models\FinancialEntry;
use App\Models\LegalCase;
use App\Models\Person;
use App\Models\Workspace;
use App\Support\Financials\CsvExport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Builds the ZIP behind a WorkspaceExport: every pessoa, processo,
 * andamento, compromisso and lançamento as CSV (what a lawyer opens
 * straight in Excel) and JSON (complete, for migrating to another system),
 * plus the actual document files — a real portability export, not a
 * metadata list pointing at files left behind.
 *
 * Runs inside a queued job with no authenticated user, so every query is
 * scoped by workspace_id EXPLICITLY (the BelongsToWorkspace global scope is
 * inert here) — same reasoning as SendDailyDeadlineDigests.
 */
class WorkspaceArchive
{
    /**
     * @return int the final file size in bytes
     */
    public function build(Workspace $workspace, string $destinationPath): int
    {
        $zip = new ZipArchive;

        if ($zip->open($destinationPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Não foi possível criar o arquivo de exportação em {$destinationPath}.");
        }

        $zip->addFromString('LEIA-ME.txt', $this->readme($workspace));

        $this->addTable($zip, 'pessoas', $this->people($workspace));
        $this->addTable($zip, 'processos', $this->cases($workspace));
        $this->addTable($zip, 'andamentos', $this->movements($workspace));
        $this->addTable($zip, 'agenda', $this->events($workspace));
        $this->addTable($zip, 'financeiro', $this->financials($workspace));
        $this->addTable($zip, 'documentos', $this->documentsMeta($workspace));

        $this->addDocumentFiles($zip, $workspace);

        $zip->close();

        return (int) filesize($destinationPath);
    }

    private function readme(Workspace $workspace): string
    {
        $now = CarbonImmutable::now('America/Sao_Paulo')->format('d/m/Y H:i');

        return <<<TXT
        Exportação de dados — {$workspace->name}
        Gerada em {$now}.

        Esta é uma cópia completa dos dados do seu escritório no Juris, para você
        levar consigo a qualquer momento — é o seu direito de portabilidade
        (LGPD, art. 18, V).

        O que tem aqui:

          dados/*.csv   - abra no Excel ou Google Sheets.
          dados/*.json  - o mesmo conteúdo, completo, para importar em outro sistema.
          documentos/   - os arquivos de verdade, organizados por processo (na
                          pasta "sem-processo" quando o documento não está
                          vinculado a nenhum, e "modelos" para os modelos do
                          escritório). Toda versão de cada documento está aqui,
                          não só a mais recente.
        TXT;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function addTable(ZipArchive $zip, string $name, array $rows): void
    {
        $zip->addFromString("dados/{$name}.json", json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $csv = CsvExport::bom();

        if ($rows !== []) {
            $csv .= CsvExport::line(array_map('strval', array_keys($rows[0])));

            foreach ($rows as $row) {
                $csv .= CsvExport::line(array_map(
                    fn (mixed $value) => is_bool($value) ? ($value ? 'sim' : 'não') : (string) ($value ?? ''),
                    $row,
                ));
            }
        }

        $zip->addFromString("dados/{$name}.csv", $csv);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function people(Workspace $workspace): array
    {
        return Person::query()
            ->where('workspace_id', $workspace->id)
            ->orderBy('name')
            ->get()
            ->map(fn (Person $person) => [
                'uuid' => $person->uuid,
                'tipo' => $person->type->label(),
                'nome' => $person->name,
                'nome_curto' => $person->display_name,
                'documento' => $person->documentFormatted(),
                'email' => $person->email,
                'telefone' => $person->phone,
                'contato_principal' => $person->main_contact,
                'cidade' => $person->address_city,
                'estado' => $person->address_state,
                'criado_em' => $person->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function cases(Workspace $workspace): array
    {
        return LegalCase::query()
            ->where('workspace_id', $workspace->id)
            ->with('client')
            ->orderBy('title')
            ->get()
            ->map(fn (LegalCase $case) => [
                'uuid' => $case->uuid,
                'titulo' => $case->title,
                'cnj' => $case->cnjFormatted(),
                'status' => $case->status->label(),
                'fase' => $case->phase->label(),
                'area' => $case->area->label(),
                'tribunal' => $case->court,
                'valor_causa_centavos' => $case->claim_amount_cents,
                'cliente' => $case->client?->shortName(),
                'criado_em' => $case->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function movements(Workspace $workspace): array
    {
        return CaseMovement::query()
            ->where('workspace_id', $workspace->id)
            ->with('legalCase')
            ->orderByDesc('occurred_on')
            ->get()
            ->map(fn (CaseMovement $movement) => [
                'processo' => $movement->legalCase?->title,
                'data' => $movement->occurred_on?->toDateString(),
                'titulo' => $movement->title,
                'descricao' => $movement->description,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function events(Workspace $workspace): array
    {
        return CalendarEvent::query()
            ->where('workspace_id', $workspace->id)
            ->with('legalCase')
            ->orderBy('starts_at')
            ->get()
            ->map(fn (CalendarEvent $event) => [
                'tipo' => $event->type->label(),
                'titulo' => $event->title,
                'inicio' => $event->starts_at?->toIso8601String(),
                'fim' => $event->ends_at?->toIso8601String(),
                'cumprido_em' => $event->completed_at?->toIso8601String(),
                'processo' => $event->legalCase?->title,
                'local' => $event->location,
            ])
            ->all();
    }

    /**
     * One row per parcela — even the à-vista lançamento is one, same shape
     * as the financeiro's own CSV export.
     *
     * @return list<array<string, mixed>>
     */
    private function financials(Workspace $workspace): array
    {
        $rows = [];

        FinancialEntry::query()
            ->where('workspace_id', $workspace->id)
            ->with(['installments', 'legalCase', 'person'])
            ->orderBy('created_at')
            ->each(function (FinancialEntry $entry) use (&$rows) {
                $total = $entry->installments->count();

                foreach ($entry->installments as $installment) {
                    $rows[] = [
                        'tipo' => $entry->type->label(),
                        'descricao' => $entry->description,
                        'processo' => $entry->legalCase?->title,
                        'cliente' => $entry->person?->shortName(),
                        'parcela' => "{$installment->number}/{$total}",
                        'vencimento' => $installment->due_date->toDateString(),
                        'valor_centavos' => $installment->amount_cents,
                        'pago_em' => $installment->paid_at?->toDateString(),
                        'situacao' => $installment->status()->label(),
                    ];
                }
            });

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function documentsMeta(Workspace $workspace): array
    {
        return Document::query()
            ->where('workspace_id', $workspace->id)
            ->with(['versions', 'legalCase'])
            ->orderBy('title')
            ->get()
            ->map(fn (Document $document) => [
                'titulo' => $document->title,
                'modelo' => $document->is_template,
                'processo' => $document->legalCase?->title,
                'versoes' => $document->versions->count(),
                'criado_em' => $document->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * The actual bytes, every version of every document — grouped by
     * processo so the archive reads like the Hub does. A version whose file
     * is missing on disk is skipped rather than failing the whole export;
     * that inconsistency is a separate problem the export cannot fix.
     */
    private function addDocumentFiles(ZipArchive $zip, Workspace $workspace): void
    {
        Document::query()
            ->where('workspace_id', $workspace->id)
            ->with(['versions', 'legalCase'])
            ->each(function (Document $document) use ($zip) {
                $folder = match (true) {
                    $document->is_template => 'modelos',
                    $document->legalCase !== null => $this->sanitizeSegment($document->legalCase->cnjFormatted() ?? $document->legalCase->title),
                    default => 'sem-processo',
                };

                foreach ($document->versions as $version) {
                    if (! Storage::disk($version->disk)->exists($version->path)) {
                        continue;
                    }

                    $name = $version->version > 1
                        ? $this->withVersionSuffix($version->original_name, $version->version)
                        : $version->original_name;

                    $zip->addFile(
                        Storage::disk($version->disk)->path($version->path),
                        "documentos/{$folder}/".$this->sanitizeSegment($name),
                    );
                }
            });
    }

    /** Strips characters that are unsafe as a folder/file name inside the ZIP. */
    private function sanitizeSegment(string $name): string
    {
        return trim(preg_replace('/[\\\\\/:*?"<>|]+/', '-', $name) ?? $name);
    }

    private function withVersionSuffix(string $filename, int $version): string
    {
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $base = pathinfo($filename, PATHINFO_FILENAME);

        return $extension !== '' ? "{$base} (v{$version}).{$extension}" : "{$base} (v{$version})";
    }
}
