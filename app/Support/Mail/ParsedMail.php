<?php

namespace App\Support\Mail;

use Illuminate\Support\Carbon;

/** Ausgelesene Kopfdaten und Text einer E-Mail */
class ParsedMail
{
    public function __construct(
        public ?string $subject = null,
        public ?string $from = null,
        public ?string $to = null,
        public ?Carbon $date = null,
        public ?string $text = null,
    ) {}
}
