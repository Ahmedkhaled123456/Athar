<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $userName;
    public string $amountFormatted;
    public string $currency;
    public string $paymentMethod;
    public string $orderReference;
    public string $paidAt;

    public function __construct(
        public Payment $payment,
    ) {
        $user = $payment->user;
        $this->userName = $user?->full_name ?? $user?->name ?? 'Customer';
        $this->amountFormatted = number_format($payment->amount_cents / 100, 2);
        $this->currency = $payment->currency ?? 'EGP';
        $this->paymentMethod = ucfirst($payment->payment_method ?? 'card');
        $this->orderReference = $payment->order_reference ?? '';
        $this->paidAt = $payment->paid_at?->format('M d, Y h:i A') ?? now()->format('M d, Y h:i A');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Athar – Payment Confirmation',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-confirmation',
        );
    }
}
