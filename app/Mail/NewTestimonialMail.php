<?php

namespace App\Mail;

use App\Models\Testimonial;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewTestimonialMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Testimonial $testimonial) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Novo testemunho pendente de aprovação no site NBTech',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.testimonial-submission',
        );
    }
}
