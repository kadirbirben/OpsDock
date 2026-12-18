<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MonthlyPrinterReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $year,
        public int $month,
        public array $report,
        public ?string $excelBinary = null,
        public ?string $excelFilename = null
    ) {}

    public function envelope(): Envelope
    {
        $monthName = \Carbon\Carbon::create($this->year, $this->month, 1)->translatedFormat('F');

        return new Envelope(
            subject: "OpsDock – Aylık Yazıcı Sayaç ve Kopya Raporu ({$monthName} {$this->year})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.printers.monthly_report',
        );
    }

    public function attachments(): array
    {
        $attachments = [];

        if ($this->excelBinary && $this->excelFilename) {
            $attachments[] = Attachment::fromData(fn() => $this->excelBinary, $this->excelFilename)
                ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }

        return $attachments;
    }
}
