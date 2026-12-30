<?php

namespace App\Mail;

use App\Models\SuratMasuk;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SuratMasukWorkflowNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SuratMasuk $suratMasuk,
        public string $judul,
        public string $pesan
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[E-Office DKP] ' . $this->judul,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.surat_masuk_workflow',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
