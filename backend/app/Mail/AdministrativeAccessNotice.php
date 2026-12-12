<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;

class AdministrativeAccessNotice extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $companyName, public string $eventName) {}

    public function build(): static
    {
        return $this->subject('Multitena · Aviso de acceso')
            ->view('mail.administrative-access');
    }
}
