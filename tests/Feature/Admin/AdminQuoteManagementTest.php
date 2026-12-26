<?php

namespace Tests\Feature\Admin;

use App\Models\Quote;
use App\Models\User;
use App\Services\QuoteService;
use App\Support\QuoteStatuses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminQuoteManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_create_update_and_delete_draft_quote(): void
    {
        $admin = $this->admin();

        $storePayload = [
            'title' => 'Website institucional',
            'status' => QuoteStatuses::DRAFT,
            'document_type' => 'proforma',
            'issue_date' => '25/03/2026',
            'due_date' => '10/04/2026',
            'client_name' => 'Empresa X',
            'client_email' => 'geral@empresa.pt',
            'tax_rate' => 23,
            'notes' => 'Notas iniciais',
            'items' => [
                ['description' => 'Design', 'quantity' => 2, 'unit_price' => 100],
                ['description' => 'Desenvolvimento', 'quantity' => 1, 'unit_price' => 100],
            ],
        ];

        $createResponse = $this->actingAs($admin)->post(route('admin.quotes.store'), $storePayload);

        $quote = Quote::query()->firstOrFail();

        $createResponse->assertRedirect(route('admin.quotes.edit', $quote));
        $this->assertSame('ORC-202603-0001', $quote->number);
        $this->assertSame('300.00', $quote->subtotal);
        $this->assertSame('69.00', $quote->tax_total);
        $this->assertSame('369.00', $quote->total);
        $this->assertCount(2, $quote->items);

        $updateResponse = $this->actingAs($admin)->put(route('admin.quotes.update', $quote), [
            ...$storePayload,
            'title' => 'Website institucional atualizado',
            'issue_date' => '25/03/2026',
            'items' => [
                ['description' => 'Design revisto', 'quantity' => 1, 'unit_price' => 250],
            ],
        ]);

        $updateResponse->assertSessionHas('status');
        $quote->refresh();
        $this->assertSame('Website institucional atualizado', $quote->title);
        $this->assertSame('250.00', $quote->subtotal);
        $this->assertSame('307.50', $quote->total);
        $this->assertCount(1, $quote->items);

        $deleteResponse = $this->actingAs($admin)->delete(route('admin.quotes.destroy', $quote));

        $deleteResponse->assertRedirect(route('admin.quotes.index'));
        $this->assertSoftDeleted('quotes', ['id' => $quote->id]);
    }

    public function test_emitted_quote_cannot_be_deleted(): void
    {
        $admin = $this->admin();

        $quote = Quote::query()->create([
            'number' => 'ORC-202603-0001',
            'title' => 'Projeto emitido',
            'status' => QuoteStatuses::EMITTED,
            'document_type' => 'proforma',
            'issue_date' => '2026-03-25',
            'due_date' => '2026-04-10',
            'client_name' => 'Empresa X',
            'tax_rate' => 23,
            'subtotal' => 100,
            'tax_total' => 23,
            'total' => 123,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.quotes.destroy', $quote));

        $response->assertSessionHas('error');
        $this->assertNotSoftDeleted('quotes', ['id' => $quote->id]);
    }

    public function test_emitted_quote_update_ignores_status_and_blocks_document_type_change(): void
    {
        $this->admin();

        $quote = Quote::query()->create([
            'number' => 'ORC-202603-0001',
            'title' => 'Projeto emitido',
            'status' => QuoteStatuses::EMITTED,
            'document_type' => 'proforma',
            'issue_date' => '2026-03-25',
            'due_date' => '2026-04-10',
            'client_name' => 'Empresa X',
            'tax_rate' => 23,
            'subtotal' => 100,
            'tax_total' => 23,
            'total' => 123,
        ]);

        $service = app(QuoteService::class);

        $service->update($quote, [
            'title' => 'Projeto emitido atualizado',
            'status' => QuoteStatuses::PAID,
            'document_type' => 'proforma',
            'issue_date' => '2026-03-25',
            'due_date' => '2026-04-10',
            'client_name' => 'Empresa X',
            'tax_rate' => 23,
            'items' => [
                ['description' => 'Linha', 'quantity' => 1, 'unit_price' => 100],
            ],
        ]);

        $this->assertSame(QuoteStatuses::EMITTED, $quote->fresh()->status);

        $this->expectException(ValidationException::class);

        $service->update($quote, [
            'title' => 'Projeto emitido atualizado',
            'status' => QuoteStatuses::EMITTED,
            'document_type' => 'fatura-recibo',
            'issue_date' => '2026-03-25',
            'due_date' => '2026-04-10',
            'client_name' => 'Empresa X',
            'tax_rate' => 23,
            'items' => [
                ['description' => 'Linha', 'quantity' => 1, 'unit_price' => 100],
            ],
        ]);
    }

    public function test_created_quote_always_starts_as_draft_and_can_be_cancelled(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.quotes.store'), [
            'title' => 'Novo orçamento',
            'status' => QuoteStatuses::PAID,
            'document_type' => 'fatura-recibo',
            'issue_date' => '25/03/2026',
            'client_name' => 'Empresa X',
            'tax_rate' => 23,
            'items' => [
                ['description' => 'Serviço', 'quantity' => 1, 'unit_price' => 100],
            ],
        ])->assertRedirect();

        $quote = Quote::query()->firstOrFail();
        $this->assertSame(QuoteStatuses::DRAFT, $quote->status);

        $response = $this->actingAs($admin)->patch(route('admin.quotes.cancel', $quote));

        $response->assertSessionHas('status');
        $this->assertSame(QuoteStatuses::CANCELLED, $quote->fresh()->status);
    }
}
