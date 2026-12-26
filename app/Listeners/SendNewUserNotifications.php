<?php

namespace App\Listeners;

use App\Mail\WebsiteNotificationMail;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Mail;

class SendNewUserNotifications
{
    /**
     * Handle the event.
     */
    public function handle(Registered $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        Mail::to($user->email)->send(new WebsiteNotificationMail(
            subjectLine: 'Welcome to '.config('app.name', 'Laravel'),
            heading: 'Welcome, '.$user->name.'!',
            messageText: 'Thank you for creating an account with us. Please verify your email address to complete your setup.',
            details: [
                'Name' => $user->name,
                'Email' => $user->email,
                'Role' => ucfirst($user->role ?? 'customer'),
            ],
        ));

        $staffEmails = User::adminEmails()
            ->merge(User::ownerEmails())
            ->unique()
            ->reject(fn (string $email) => $email === strtolower(trim($user->email)));

        foreach ($staffEmails as $email) {
            Mail::to($email)->send(new WebsiteNotificationMail(
                subjectLine: 'New User Registered - '.$user->name,
                heading: 'New user registration',
                messageText: 'A new user has just registered on the website.',
                details: [
                    'Name' => $user->name,
                    'Email' => $user->email,
                    'Role' => ucfirst($user->role ?? 'customer'),
                    'Registered At' => now()->toDateTimeString(),
                ],
            ));
        }
    }
}
