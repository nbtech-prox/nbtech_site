<?php

namespace Tests\Unit;

use Illuminate\Mail\Mailer;
use InvalidArgumentException;
use Tests\TestCase;

class BrevoMailTransportTest extends TestCase
{
    public function test_brevo_mailer_is_built_from_config(): void
    {
        config(['mail.mailers.brevo.key' => 'test-brevo-key']);

        $mailer = app('mail.manager')->mailer('brevo');

        $this->assertInstanceOf(Mailer::class, $mailer);
    }

    public function test_brevo_mailer_requires_api_key(): void
    {
        config(['mail.mailers.brevo.key' => null]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('BREVO_API_KEY não está definida.');

        app('mail.manager')->mailer('brevo');
    }
}
