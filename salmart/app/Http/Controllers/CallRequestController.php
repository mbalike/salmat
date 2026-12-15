<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class CallRequestController extends Controller
{
    /**
     * Email the footer's discovery call request to the Salmart team.
     */
    public function store(Request $request): RedirectResponse
    {
        $back = url()->previous('/').'#call-request';

        $validator = validator($request->only('email'), [
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return redirect($back)->withErrors($validator, 'callRequest')->withInput($request->only('email'));
        }

        $email = $validator->validated()['email'];

        try {
            Mail::raw("New discovery call request from the website footer.\n\nEmail: {$email}", function ($message) use ($email) {
                $message->to(config('mail.contact_address'))
                    ->replyTo($email)
                    ->subject('Discovery call request');
            });
        } catch (Throwable $e) {
            report($e);

            return redirect($back)
                ->withErrors(['email' => 'We could not send your request. Please email us directly.'], 'callRequest')
                ->withInput($request->only('email'));
        }

        return redirect($back)->with('call_request_sent', true);
    }
}
