<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    private array $valid = [
        'name' => 'Guest Person',
        'email' => 'guest@example.com',
        'phone' => '+255 700 000 000',
        'company' => 'Example Ltd',
        'interest' => 'MICE Services',
        'date' => '2027-01-20',
        'subject' => 'Conference',
        'message' => 'We need help with a conference.',
    ];

    public function test_submission_notifies_the_team(): void
    {
        $this->assertSame('relations@salmartdiplomatic.com', config('mail.contact_address'));

        $this->followingRedirects()->post('/contact', $this->valid)
            ->assertOk()
            ->assertSee('Your message has been sent');

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $message = $messages[0]->getOriginalMessage();
        $this->assertSame('relations@salmartdiplomatic.com', $message->getTo()[0]->getAddress());
        $this->assertSame('guest@example.com', $message->getReplyTo()[0]->getAddress());
        foreach ($this->valid as $value) {
            $this->assertStringContainsString($value, $message->getTextBody());
        }
    }

    public function test_optional_fields_can_be_blank(): void
    {
        $this->post('/contact', array_merge($this->valid, [
            'phone' => '', 'company' => '', 'interest' => '', 'date' => '', 'subject' => '',
        ]))->assertSessionHas('contact_sent');
    }

    public function test_invalid_submission_keeps_what_was_typed(): void
    {
        $this->followingRedirects()->post('/contact', array_merge($this->valid, ['email' => 'nope']))
            ->assertSee('must be a valid email address')
            ->assertSee('We need help with a conference.')
            ->assertSee('value="Guest Person"', false);

        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_mail_failure_shows_an_error(): void
    {
        Mail::shouldReceive('raw')->andThrow(new \RuntimeException('SMTP down'));

        $this->post('/contact', $this->valid)->assertSessionHasErrorsIn('contact', ['form']);
    }
}
