<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class ContactController extends Controller
{
    private const LABELS = [
        'name' => 'Name',
        'email' => 'Email',
        'phone' => 'Phone',
        'company' => 'Company / Organization',
        'interest' => 'Service interested in',
        'date' => 'Preferred date',
        'subject' => 'Subject',
        'message' => 'Message',
    ];

    /**
     * Email a contact form submission to the Salmart team.
     */
    public function store(Request $request): RedirectResponse
    {
        $input = $request->only(array_keys(self::LABELS));

        $validator = validator($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:255'],
            'interest' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        if ($validator->fails()) {
            return redirect('/contact#contact-form')->withErrors($validator, 'contact')->withInput($input);
        }

        $data = $validator->validated();

        try {
            Mail::raw($this->body($data), function ($message) use ($data) {
                $message->to(config('mail.contact_address'))
                    ->replyTo($data['email'], Str::squish($data['name']))
                    ->subject('Website enquiry: '.Str::squish($data['subject'] ?? $data['name']));
            });
        } catch (Throwable $e) {
            report($e);

            return redirect('/contact#contact-form')
                ->withErrors(['form' => 'We could not send your message. Please try again or email us directly.'], 'contact')
                ->withInput($input);
        }

        return redirect('/contact#contact-form')->with('contact_sent', true);
    }

    private function body(array $data): string
    {
        $lines = ['New message from the website contact form.', ''];

        foreach (self::LABELS as $field => $label) {
            if ($field !== 'message') {
                $lines[] = $label.': '.($data[$field] ?? '-');
            }
        }

        return implode("\n", [...$lines, '', 'Message:', $data['message']]);
    }
}
