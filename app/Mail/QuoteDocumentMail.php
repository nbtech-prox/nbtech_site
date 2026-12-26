<?php

namespace App\Mail;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class QuoteDocumentMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Quote $quote,
        public readonly string $documentType,
        public readonly string $documentNumber,
        public readonly string $filename,
        public readonly string $pdfContentBase64,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->documentType.' '.$this->documentNumber.' | NBTech',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.quote-document',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => base64_decode($this->pdfContentBase64), $this->filename)
                ->withMime('application/pdf'),
        ];
    }
}
