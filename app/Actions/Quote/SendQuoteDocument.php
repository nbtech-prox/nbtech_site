<?php

namespace App\Actions\Quote;

use App\Mail\QuoteDocumentMail;
use App\Models\Quote;
use Illuminate\Support\Facades\Mail;

class SendQuoteDocument
{
    public function __construct(private readonly DownloadQuoteDocument $documents) {}

    public function handle(Quote $quote, string $type, string $email): void
    {
        $document = $this->documents->build($quote, $type);

        Mail::mailer('geral')
            ->to($email)
            ->queue(new QuoteDocumentMail(
                quote: $quote,
                documentType: $document->documentType,
                documentNumber: $document->documentNumber,
                filename: $document->filename,
                pdfContentBase64: base64_encode($document->content),
            ));
    }
}
