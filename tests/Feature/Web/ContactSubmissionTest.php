<?php

namespace Tests\Feature\Web;

use App\Mail\NewContactMessageMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class ContactSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_creates_a_contact_message(): void
    {
        Mail::fake();
        config(['mail.recipients.contact' => 'contacto@nbtech.pt']);

        $payload = [
            'name' => 'Rita Silva',
            'email' => 'rita@empresa.pt',
            'company' => 'Empresa PT',
            'message' => 'Precisamos de uma plataforma digital com integrações API.',
        ];

        $response = $this->post(route('contact.store'), $payload);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Mensagem enviada com sucesso. A NBTech recebeu o teu contacto e responderá assim que possível.');

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'rita@empresa.pt',
            'name' => 'Rita Silva',
            'type' => 'contact',
        ]);

        Mail::assertQueued(NewContactMessageMail::class, function (NewContactMessageMail $mail): bool {
            return $mail->hasTo('contacto@nbtech.pt')
                && $mail->message->email === 'rita@empresa.pt';
        });
    }

    public function test_contact_form_validation_messages_are_in_portuguese(): void
    {
        $response = $this->from(route('contact.index'))->post(route('contact.store'), [
            'email' => 'invalido',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'message']);
        $this->assertSame(
            'O campo nome é obrigatório.',
            session('errors')->first('name'),
        );
    }

    public function test_contact_form_still_succeeds_when_mail_delivery_fails(): void
    {
        config(['mail.recipients.contact' => 'contacto@nbtech.pt']);

        Mail::shouldReceive('to')
            ->once()
            ->with('contacto@nbtech.pt')
            ->andThrow(new RuntimeException('SMTP indisponível'));

        $response = $this->post(route('contact.store'), [
            'name' => 'Rita Silva',
            'email' => 'rita@empresa.pt',
            'company' => 'Empresa PT',
            'message' => 'Mensagem geral para testar falha de email.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Mensagem enviada com sucesso. A NBTech recebeu o teu contacto e responderá assim que possível.');

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'rita@empresa.pt',
            'name' => 'Rita Silva',
            'type' => 'contact',
        ]);
    }
}
