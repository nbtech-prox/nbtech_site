<?php

namespace Tests\Feature\Admin;

use App\Mail\QuoteDocumentMail;
use App\Models\Quote;
use App\Models\User;
use App\Support\QuoteStatuses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminQuoteEmailTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function quote(array $attributes = []): Quote
    {
        $quote = Quote::query()->create([
            'number' => 'ORC-202603-0001',
            'title' => 'Website institucional',
            'status' => QuoteStatuses::DRAFT,
            'document_type' => 'proforma',
            'issue_date' => '2026-03-25',
            'due_date' => '2026-04-10',
            'client_name' => 'Empresa X',
            'client_email' => 'cliente@example.com',
            'tax_rate' => 23,
            'subtotal' => 100,
            'tax_total' => 23,
            'total' => 123,
            ...$attributes,
        ]);

        $quote->items()->create([
            'description' => 'Design',
            'quantity' => 1,
            'unit_price' => 100,
            'line_total' => 100,
            'position' => 0,
        ]);

        return $quote;
    }

    public function test_admin_can_send_quote_pdf_by_email_via_geral_mailer(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $quote = $this->quote();

        $response = $this->actingAs($admin)->post(route('admin.quotes.send-pdf', $quote), [
            'type' => 'orcamento',
            'email' => 'cliente@example.com',
        ]);

        $response->assertSessionHas('status');

        Mail::assertQueued(QuoteDocumentMail::class, function (QuoteDocumentMail $mail) use ($quote): bool {
            return $mail->hasTo('cliente@example.com')
                && $mail->mailer === 'geral'
                && $mail->quote->is($quote)
                && $mail->documentType === 'Orçamento'
                && count($mail->attachments()) === 1
                && str_starts_with(base64_decode($mail->pdfContentBase64), '%PDF');
        });
    }

    public function test_sending_unissued_proforma_pdf_returns_error(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $quote = $this->quote();

        $response = $this->actingAs($admin)
            ->from(route('admin.quotes.show', $quote))
            ->post(route('admin.quotes.send-pdf', $quote), [
                'type' => 'proforma',
                'email' => 'cliente@example.com',
            ]);

        $response->assertSessionHas('error');
        Mail::assertNothingQueued();
    }
}
