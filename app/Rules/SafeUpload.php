<?php

namespace App\Rules;

use App\Support\Documents\AllowedUploads;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Rejects a file whose real content does not match the extension it claims.
 *
 * Laravel's `mimetypes:` already reads the content instead of the name, but on
 * its own it would happily accept an executable renamed to contrato.pdf if the
 * executable's own type were somewhere in the allowed list. This rule closes
 * that gap by requiring extension and detected type to agree.
 */
class SafeUpload implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('Envie um arquivo válido.');

            return;
        }

        $extension = strtolower($value->getClientOriginalExtension());

        if (! in_array($extension, AllowedUploads::extensions(), true)) {
            $fail('Tipo de arquivo não permitido. Aceitos: '.AllowedUploads::extensionsLabel().'.');

            return;
        }

        // getMimeType() reads the file's bytes (finfo), NOT the client-declared
        // type or the file name — that is the whole point of this check.
        if (! AllowedUploads::matches($extension, (string) $value->getMimeType())) {
            $fail('O conteúdo do arquivo não corresponde à extensão informada.');
        }
    }
}
