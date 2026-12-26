<?php

namespace AdamMarshall\FilamentCms\Mail;

use AdamMarshall\FilamentCms\Filament\Resources\Enquiries\EnquiryResource;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\Enquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EnquiryReceived extends Mailable
{
    public function __construct(
        public Enquiry $enquiry,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->enquiry->email, $this->enquiry->name)],
            subject: "{$this->enquiry->type}: enquiry from {$this->enquiry->name}",
        );
    }

    public function content(): Content
    {
        $panel = FilamentCmsPlugin::formsPanel();

        return new Content(
            view: 'filament-cms::mail.enquiry',
            text: 'filament-cms::mail.enquiry-text',
            with: [
                'url' => $panel ? EnquiryResource::getUrl('view', ['record' => $this->enquiry], panel: $panel->getId()) : null,
            ],
        );
    }
}
