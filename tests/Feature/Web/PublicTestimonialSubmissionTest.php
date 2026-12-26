<?php

namespace Tests\Feature\Web;

use App\Mail\NewTestimonialMail;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicTestimonialSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_testimonial_is_created_as_pending_and_notifies_admin(): void
    {
        Mail::fake();
        config(['mail.recipients.testimonial' => 'contacto@nbtech.pt']);

        $response = $this->post(route('testimonials.store'), [
            'name' => 'Joana Silva',
            'company' => 'Empresa PT',
            'company_url' => 'https://example.com',
            'quote' => 'Testemunho público suficientemente longo para passar a validação.',
            'rating' => 5,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $testimonial = Testimonial::query()->firstOrFail();
        $this->assertSame('pending', $testimonial->status);

        Mail::assertQueued(NewTestimonialMail::class, function (NewTestimonialMail $mail) use ($testimonial): bool {
            return $mail->hasTo('contacto@nbtech.pt')
                && $mail->testimonial->id === $testimonial->id;
        });
    }

    public function test_public_testimonial_rejects_non_http_urls(): void
    {
        $response = $this->post(route('testimonials.store'), [
            'name' => 'Joana Silva',
            'company_url' => 'javascript://%0aalert(1)',
            'quote' => 'Testemunho público suficientemente longo para passar a validação.',
            'rating' => 5,
        ]);

        $response->assertSessionHasErrors('company_url');
        $this->assertDatabaseCount('testimonials', 0);
    }
}
