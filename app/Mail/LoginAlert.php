<?php

namespace App\Mail;

use App\Models\BlockedIp;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent to the security address when an IP address is locked out after repeated failed admin sign-ins. */
class LoginAlert extends Mailable
{
    public function __construct(public BlockedIp $block, public int $failures, public array $emails, public int $windowMinutes, public ?string $userAgent) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Security alert: repeated failed logins from '.$this->block->ip);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.login-alert');
    }
}
