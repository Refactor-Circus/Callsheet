<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Callsheet\Domains\Book\Data\BookData;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Data\Data;

/**
 * A data subject's email or phone, and the books to erase their contacts
 * from: `[{"book": "owner"|"scope", "type": ..., "id": ...}]`.
 */
final readonly class EraseContactsMatchingData extends Data
{
    /**
     * @param  list<BookData>  $books
     */
    public function __construct(
        public array $books,
        public ?string $email = null,
        public ?string $phone = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'email' => ['nullable', 'string', 'max:320', 'required_without:phone'],
            'phone' => ['nullable', 'string', 'max:64', 'required_without:email'],
            'books' => ['required', 'array', 'min:1', 'max:100'],
            'books.*.book' => ['required', Rule::in(['owner', 'scope'])],
            'books.*.type' => ['required', 'string', 'max:191'],
            'books.*.id' => ['required', 'string', 'max:191'],
        ];
    }

    /**
     * @param  array<array-key, mixed>  $validated
     * @return array<array-key, mixed>
     */
    protected static function prepare(array $validated): array
    {
        $morphs = app(Morphs::class);
        $books = [];

        foreach (is_array($validated['books'] ?? null) ? $validated['books'] : [] as $book) {
            if (is_array($book) && is_string($book['type'] ?? null) && is_string($book['id'] ?? null)) {
                $model = $morphs->find($book['book'] === 'scope' ? ['scopes'] : ['owners'], $book['type'], $book['id']);
                $books[] = $book['book'] === 'scope' ? BookData::scope($model) : BookData::owner($model);
            }
        }

        return [...$validated, 'books' => $books];
    }
}
