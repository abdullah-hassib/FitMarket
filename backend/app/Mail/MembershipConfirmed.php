<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MembershipConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $memberName,
        public readonly string $planName,
        public readonly int $durationMonths,
        public readonly int $amountCents,
    ) {
    }

    public function build(): self
    {
        return $this->subject('FitMarket membership confirmed')
            ->text('emails.membership-confirmed');
    }
}
