<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InfoUjianWaliMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{bidang: string, token: string, jadwal: string}>  $itemsLomba
     */
    public function __construct(
        public readonly string $namaPeserta,
        public readonly string $kodePeserta,
        public readonly array $itemsLomba,
        public readonly ?string $grupWaUrl,
    ) {}

    public function build(): self
    {
        return $this
            ->subject('Informasi Token, Jadwal & Grup WA Ujian — Lumina Kids')
            ->view('emails.info-ujian-wali');
    }
}