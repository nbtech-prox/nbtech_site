<?php

namespace App\Services;

use App\Models\Quote;
use App\Support\QuoteDocumentTypes;
use App\Support\QuoteStatuses;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuoteService
{
    public function __construct(private readonly DocumentNumberService $numbers) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated): Quote
    {
        $payload = $this->sanitizePayload($validated);

        return DB::transaction(function () use ($payload): Quote {
            $quote = Quote::query()->create([
                'number' => $this->generateNumber($payload['issue_date']),
                'title' => $payload['title'],
                'status' => QuoteStatuses::DRAFT,
                'document_type' => $payload['document_type'],
                'issue_date' => $payload['issue_date'],
                'due_date' => $payload['due_date'],
                'client_name' => $payload['client_name'],
                'client_email' => $payload['client_email'],
                'client_phone' => $payload['client_phone'],
                'client_nif' => $payload['client_nif'],
                'client_address' => $payload['client_address'],
                'tax_rate' => $payload['tax_rate'],
                'subtotal' => $payload['subtotal'],
                'tax_total' => $payload['tax_total'],
                'total' => $payload['total'],
                'notes' => $payload['notes'],
            ]);

            foreach ($payload['items'] as $index => $item) {
                $quote->items()->create([
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                    'position' => $index,
                ]);
            }

            return $quote->load('items');
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(Quote $quote, array $validated): Quote
    {
        if ($quote->status === QuoteStatuses::PAID) {
            throw ValidationException::withMessages([
                'status' => 'Um orçamento pago não pode ser editado.',
            ]);
        }

        $payload = $this->sanitizePayload($validated);

        if ($quote->status !== QuoteStatuses::DRAFT && $payload['document_type'] !== $quote->document_type) {
            throw ValidationException::withMessages([
                'document_type' => 'O tipo de documento não pode ser alterado após a emissão.',
            ]);
        }

        return DB::transaction(function () use ($quote, $payload): Quote {
            $quote->update([
                'title' => $payload['title'],
                'document_type' => $payload['document_type'],
                'issue_date' => $payload['issue_date'],
                'due_date' => $payload['due_date'],
                'client_name' => $payload['client_name'],
                'client_email' => $payload['client_email'],
                'client_phone' => $payload['client_phone'],
                'client_nif' => $payload['client_nif'],
                'client_address' => $payload['client_address'],
                'tax_rate' => $payload['tax_rate'],
                'subtotal' => $payload['subtotal'],
                'tax_total' => $payload['tax_total'],
                'total' => $payload['total'],
                'notes' => $payload['notes'],
            ]);

            $quote->items()->delete();

            foreach ($payload['items'] as $index => $item) {
                $quote->items()->create([
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                    'position' => $index,
                ]);
            }

            return $quote->load('items');
        });
    }

    public function markInvoiced(Quote $quote): Quote
    {
        if (! $quote->canMarkInvoiced()) {
            throw ValidationException::withMessages([
                'status' => 'Este orçamento não pode ser marcado como emitido no estado atual.',
            ]);
        }

        return DB::transaction(function () use ($quote): Quote {
            $quote->update(['status' => QuoteStatuses::EMITTED]);

            if ($quote->document_type === QuoteDocumentTypes::PROFORMA && ! $quote->proforma_number) {
                $quote->update([
                    'proforma_number' => $this->generateDocumentNumber('PRF', $quote->issue_date?->toDateString()),
                ]);
            }

            if ($quote->document_type === QuoteDocumentTypes::INVOICE_RECEIPT && ! $quote->invoice_receipt_number) {
                $quote->update([
                    'invoice_receipt_number' => $this->generateDocumentNumber('FR', $quote->issue_date?->toDateString()),
                ]);
            }

            return $quote->refresh();
        });
    }

    public function markPaid(Quote $quote): Quote
    {
        if (! $quote->canMarkPaid()) {
            throw ValidationException::withMessages([
                'status' => 'Este orçamento não pode ser marcado como pago no estado atual.',
            ]);
        }

        return DB::transaction(function () use ($quote): Quote {
            $quote->update(['status' => QuoteStatuses::PAID]);

            if (! $quote->invoice_receipt_number) {
                $quote->update([
                    'invoice_receipt_number' => $this->generateDocumentNumber('FR', $quote->issue_date?->toDateString()),
                ]);
            }

            return $quote->refresh();
        });
    }

    public function cancel(Quote $quote): Quote
    {
        if (! $quote->canCancel()) {
            throw ValidationException::withMessages([
                'status' => 'Este orçamento não pode ser cancelado no estado atual.',
            ]);
        }

        $quote->update(['status' => QuoteStatuses::CANCELLED]);

        return $quote->refresh();
    }

    public function delete(Quote $quote): void
    {
        if ($quote->status !== QuoteStatuses::DRAFT) {
            throw ValidationException::withMessages([
                'quote' => 'Apenas orçamentos em rascunho podem ser eliminados.',
            ]);
        }

        $quote->delete();
    }

    public function resolveDocumentNumber(Quote $quote, string $type): string
    {
        if ($type === 'orcamento') {
            return $quote->number;
        }

        if ($type === QuoteDocumentTypes::PROFORMA) {
            if (! $quote->proforma_number) {
                throw new \DomainException('A fatura proforma ainda não foi emitida.');
            }

            return (string) $quote->proforma_number;
        }

        if (! $quote->invoice_receipt_number) {
            throw new \DomainException('A fatura/recibo ainda não foi emitida.');
        }

        return (string) $quote->invoice_receipt_number;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function sanitizePayload(array $validated): array
    {
        $taxRate = round((float) ($validated['tax_rate'] ?? 23), 2);

        $items = collect($validated['items'] ?? [])
            ->map(function (array $item): array {
                $quantityHundredths = (int) round(((float) $item['quantity']) * 100);
                $unitPriceCents = (int) round(((float) $item['unit_price']) * 100);
                $lineTotalCents = (int) round(($quantityHundredths * $unitPriceCents) / 100);

                return [
                    'description' => trim((string) $item['description']),
                    'quantity' => $quantityHundredths / 100,
                    'unit_price' => $unitPriceCents / 100,
                    'line_total' => $lineTotalCents / 100,
                    'line_total_cents' => $lineTotalCents,
                ];
            })
            ->filter(fn (array $item): bool => $item['description'] !== '')
            ->values();

        $subtotalCents = (int) $items->sum('line_total_cents');
        $taxTotalCents = (int) round($subtotalCents * ($taxRate / 100));
        $totalCents = $subtotalCents + $taxTotalCents;

        return [
            'title' => trim((string) $validated['title']),
            'document_type' => $validated['document_type'],
            'issue_date' => $validated['issue_date'],
            'due_date' => ($validated['document_type'] ?? null) === QuoteDocumentTypes::PROFORMA
                ? ($validated['due_date'] ?? null)
                : null,
            'client_name' => trim((string) $validated['client_name']),
            'client_email' => $validated['client_email'] ?? null,
            'client_phone' => $validated['client_phone'] ?? null,
            'client_nif' => $validated['client_nif'] ?? null,
            'client_address' => $validated['client_address'] ?? null,
            'tax_rate' => $taxRate,
            'notes' => $validated['notes'] ?? null,
            'items' => $items->map(function (array $item): array {
                unset($item['line_total_cents']);

                return $item;
            })->all(),
            'subtotal' => $subtotalCents / 100,
            'tax_total' => $taxTotalCents / 100,
            'total' => $totalCents / 100,
        ];
    }

    private function generateNumber(?string $issueDate): string
    {
        return $this->numbers->nextFormatted('ORC', $this->period($issueDate));
    }

    private function generateDocumentNumber(string $prefix, ?string $issueDate): string
    {
        return $this->numbers->nextFormatted($prefix, $this->period($issueDate));
    }

    private function period(?string $date): string
    {
        if ($date) {
            try {
                return Carbon::parse($date)->format('Ym');
            } catch (\Throwable) {
                // fall back to current month
            }
        }

        return Carbon::now()->format('Ym');
    }
}
