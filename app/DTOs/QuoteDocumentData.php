<?php

namespace App\DTOs;

class QuoteDocumentData
{
    public function __construct(
        public readonly string $content,
        public readonly string $filename,
        public readonly string $documentType,
        public readonly string $documentNumber,
    ) {}
}
