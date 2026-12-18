<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Data;

/**
 * An export's body with its media type: `text/vcard;charset=utf-8` for
 * vCard, `application/vcard+json` for jCard.
 */
final readonly class ExportedContactsData
{
    public function __construct(
        public string $body,
        public string $mediaType,
        public int $count,
    ) {}
}
