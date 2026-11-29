<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Shared handling for the supporting documents (PDF or image) attached to a bank
 * account or a company account: same limits, same folder rules, same hardening.
 */
final class AccountDocumentStore
{
    /** Maximum number of documents attachable to one account. */
    public const MAX_DOCUMENTS = 5;

    /** Extensions accepted for uploaded documents. */
    public const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    /** Allowed extensions keyed by the MIME type detected from the file content. */
    private const MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Validation rules shared by every screen that accepts documents.
     *
     * @return array<string, string>
     */
    public static function rules(): array
    {
        return [
            'documents' => 'array|max:'.self::MAX_DOCUMENTS,
            'documents.*' => 'file|mimes:'.implode(',', self::EXTENSIONS).'|max:5120',
        ];
    }

    /**
     * Store an uploaded document on the public disk, keeping the original name
     * readable in the file name instead of a random hash.
     */
    public static function store(UploadedFile $file, string $directory): string
    {
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'dokumen';

        // The extension comes from the detected content, never from the uploaded name,
        // so a JPEG renamed to "laporan.exe" is still stored as ".jpg".
        $extension = self::MIME_EXTENSIONS[$file->getMimeType()] ?? null;

        if ($extension === null) {
            $extension = $file->extension();
            $extension = in_array($extension, self::EXTENSIONS, true) ? $extension : 'bin';
        }

        return $file->storeAs($directory, Str::random(8).'_'.$name.'.'.$extension, 'public');
    }

    /**
     * Keep only string paths living inside the given document folder, so a crafted
     * payload can never point deletions or links at other files on the disk.
     *
     * @param  array<int, mixed>  $paths
     * @return list<string>
     */
    public static function paths(array $paths, string $directory): array
    {
        $paths = array_filter($paths, 'is_string');

        return array_values(array_filter(
            $paths,
            fn (string $path): bool => str_starts_with($path, $directory.'/')
        ));
    }

    /**
     * Human readable file name for a stored document path.
     */
    public static function name(string $path): string
    {
        return Str::afterLast(basename($path), '_');
    }

    public static function isImage(string $path): bool
    {
        return Str::endsWith(strtolower($path), ['.jpg', '.jpeg', '.png', '.webp']);
    }
}
