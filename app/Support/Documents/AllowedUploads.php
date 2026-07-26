<?php

namespace App\Support\Documents;

/**
 * The single source of truth for what may be uploaded.
 *
 * Both halves of the check live here: the allowed extensions AND the MIME types
 * each one may legitimately carry. The rule of CLAUDE.md is that the MIME is
 * validated from the file's CONTENT (finfo), never from its name — renaming
 * payload.exe to contrato.pdf must not get past the door.
 *
 * Archives (.zip, .rar) are out: we cannot inspect what is inside them, so
 * allowing them would be a hole in exactly the check above.
 */
final class AllowedUploads
{
    /** Max upload size, in kilobytes (20 MB). */
    public const MAX_KILOBYTES = 20480;

    /**
     * extension => MIME types that content may legitimately have.
     *
     * More than one per extension because finfo reports what it sees: an empty
     * .txt is text/plain, a .csv is often text/plain too, and Office files are
     * ZIP containers that some systems report as application/zip.
     *
     * @var array<string, list<string>>
     */
    private const TYPES = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/vnd.ms-office', 'application/x-ole-storage'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'odt' => ['application/vnd.oasis.opendocument.text', 'application/zip'],
        'rtf' => ['application/rtf', 'text/rtf'],
        'txt' => ['text/plain'],
        'csv' => ['text/csv', 'text/plain'],
        'xls' => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/x-ole-storage'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
    ];

    /**
     * @return list<string>
     */
    public static function extensions(): array
    {
        return array_keys(self::TYPES);
    }

    /**
     * Every accepted MIME type, for the `mimetypes:` validation rule.
     *
     * @return list<string>
     */
    public static function mimeTypes(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::TYPES))));
    }

    /** Does this content type belong to a file with this extension? */
    public static function matches(string $extension, string $mimeType): bool
    {
        $allowed = self::TYPES[strtolower($extension)] ?? null;

        return $allowed !== null && in_array(strtolower($mimeType), $allowed, true);
    }

    /** Human list for error messages and the upload hint on screen. */
    public static function extensionsLabel(): string
    {
        return strtoupper(implode(', ', self::extensions()));
    }
}
