<?php

namespace App\Actions\Quote;

use App\DTOs\QuoteDocumentData;
use App\Models\Quote;
use App\Services\QuoteService;
use App\Support\QuoteDocumentTypes;
use Illuminate\Http\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class DownloadQuoteDocument
{
    public function __construct(private readonly QuoteService $quotes) {}

    public function handle(Quote $quote, string $type): Response
    {
        try {
            $document = $this->build($quote, $type);
        } catch (InvalidArgumentException $exception) {
            abort(404, $exception->getMessage());
        } catch (\DomainException $exception) {
            abort(SymfonyResponse::HTTP_CONFLICT, $exception->getMessage());
        }

        return response($document->content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$document->filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => 'Fri, 01 Jan 1990 00:00:00 GMT',
        ]);
    }

    public function build(Quote $quote, string $type): QuoteDocumentData
    {
        $quote->load('items');

        $types = ['orcamento' => 'Orçamento'] + QuoteDocumentTypes::labels();

        if (! isset($types[$type])) {
            throw new InvalidArgumentException('Tipo de documento inválido.');
        }

        $documentNumber = $this->quotes->resolveDocumentNumber($quote, $type);

        $pdf = app('dompdf.wrapper')->loadView('admin.quotes.pdf', [
            'quote' => $quote,
            'documentType' => $types[$type],
            'documentNumber' => $documentNumber,
            'generatedAt' => now(),
            'company' => config('invoicing.company'),
        ])->setPaper('a4');

        $filename = sprintf('%s-%s-%s.pdf', strtolower($documentNumber), $type, now()->format('YmdHis'));

        return new QuoteDocumentData(
            content: $pdf->output(),
            filename: $filename,
            documentType: $types[$type],
            documentNumber: $documentNumber,
        );
    }
}
