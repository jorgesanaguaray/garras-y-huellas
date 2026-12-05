<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Content, Envelope};

class StoreMessage extends Mailable
{
    public function __construct(public string $subjectLine, public array $data) {}
    public function envelope(): Envelope { return new Envelope(subject: $this->subjectLine); }
    public function content(): Content { return new Content(view: 'emails.store-message'); }
}
