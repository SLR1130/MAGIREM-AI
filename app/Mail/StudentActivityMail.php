<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class StudentActivityMail extends Mailable
{
    public function __construct(
        public readonly string $kind,
        public readonly ?string $actionUrl = null,
    ) {}

    public function build(): self
    {
        return $this->subject(match ($this->kind) {
            'account_verification' => 'A registration needs review in MAGIREM AI',
            'message' => 'A secure message is waiting in MAGIREM AI',
            default => 'You have an update in MAGIREM AI',
        })
            ->view('emails.student-activity');
    }
}
