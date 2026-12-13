<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

class CheckinReminder extends Mailable
{
    public function __construct(public User $user) {}

    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('reminders.unsubscribe', ['user' => $this->user->id]);
    }

    public function envelope(): Envelope
    {
        // Neutral subject on purpose: an inbox preview should not reveal anything personal.
        return new Envelope(subject: 'Your InnerSpace check-in');
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>']);
    }

    public function content(): Content
    {
        return new Content(
            html: 'emails.checkin-reminder',
            text: 'emails.checkin-reminder-text',
            with: [
                'name' => $this->user->firstName(),
                'checkinUrl' => url('/mood'),
                'settingsUrl' => url('/settings'),
                'unsubscribeUrl' => $this->unsubscribeUrl(),
            ],
        );
    }
}
