<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(): View
    {
        return view('backend.contacts.index', [
            'messages' => ContactMessage::latest()->get(),
        ]);
    }

    public function create(): View
    {
        return view('pages.contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $contactMessage = ContactMessage::create($validated);

        $staffRecipients = User::ownerEmails()
            ->merge(User::adminEmails())
            ->unique()
            ->values();

        foreach ($staffRecipients as $email) {
            Mail::to($email)->send(new ContactMessageMail(
                contactMessage: $contactMessage,
                subjectLine: 'New Contact Message: '.$contactMessage->subject,
                heading: 'New contact message received',
                messageText: 'A visitor submitted a message through the website contact form.',
                replyToSender: true,
            ));
        }

        Mail::to($contactMessage->email)->send(new ContactMessageMail(
            contactMessage: $contactMessage,
            subjectLine: 'We received your message: '.$contactMessage->subject,
            heading: 'Thank you for contacting us',
            messageText: 'We have received your message and our team will get back to you shortly.',
        ));

        return redirect()->route('contact.create')
            ->with('success', 'Your message has been sent. A confirmation email has been delivered to '.$contactMessage->email.'.');
    }
}
