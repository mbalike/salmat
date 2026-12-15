<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CallRequestTest extends TestCase
{
    public function test_valid_email_is_sent_to_the_team(): void
    {
        $this->from('/about')->followingRedirects()
            ->post('/request-call', ['email' => 'guest@example.com'])
            ->assertOk()
            ->assertSee('Your request has been sent');

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $message = $messages[0]->getOriginalMessage();
        $this->assertSame(config('mail.contact_address'), $message->getTo()[0]->getAddress());
        $this->assertSame('guest@example.com', $message->getReplyTo()[0]->getAddress());
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->from('/about')->post('/request-call', ['email' => 'nope'])
            ->assertRedirect(url('/about').'#call-request')
            ->assertSessionHasErrorsIn('callRequest', ['email']);

        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_mail_failure_shows_an_error(): void
    {
        Mail::shouldReceive('raw')->andThrow(new \RuntimeException('SMTP down'));

        $this->from('/')->post('/request-call', ['email' => 'guest@example.com'])
            ->assertSessionHasErrorsIn('callRequest', ['email']);
    }
}
