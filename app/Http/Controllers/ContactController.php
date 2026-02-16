<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use App\Mail\ContactFormMail;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function send(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'message' => 'required|string|max:5000'
            ]);

            // Use only configured clinic contact email.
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
