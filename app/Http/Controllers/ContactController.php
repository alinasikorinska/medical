<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendContactMessageRequest;
use App\Models\Setting;
use App\Mail\ContactFormMail;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function send(SendContactMessageRequest $request)
    {
        try {
            $data = $request->validated();

            $recipient = Setting::where('key', 'contact_email')->value('value');
            if (!$recipient) {
                return back()
                    ->withInput()
                    ->with('warning', 'Message could not be sent because clinic contact email is not configured.');
            }

            Mail::to($recipient)->send(new ContactFormMail($data));
            return back()->with('success', 'Message sent! We will get back to you soon.');
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('warning', 'Message could not be sent right now. Please try again in a moment.');
        }
    }
}
