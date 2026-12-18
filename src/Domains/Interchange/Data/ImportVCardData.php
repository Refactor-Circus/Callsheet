<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Data;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Data\Data;

/**
 * A vCard file (3.0 or 4.0) to import into the actor's book, or shared
 * with one of the actor's scopes.
 */
final readonly class ImportVCardData extends Data
{
    public function __construct(
        public UploadedFile|string $file,
        public ?Model $scope = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        $bytes = config('callsheet.vcard.max_bytes', 5 * 1024 * 1024);

        return [
            'file' => ['required', 'file', 'max:'.intdiv(is_int($bytes) ? $bytes : 5 * 1024 * 1024, 1024)],
            ...Morphs::scopeRules(),
        ];
    }

    public function content(): string
    {
        return $this->file instanceof UploadedFile ? (string) $this->file->get() : $this->file;
    }

    /**
     * @param  array<array-key, mixed>  $validated
     * @return array<array-key, mixed>
     */
    protected static function prepare(array $validated): array
    {
        return [...$validated, 'scope' => app(Morphs::class)->scopeFrom($validated)];
    }
}
