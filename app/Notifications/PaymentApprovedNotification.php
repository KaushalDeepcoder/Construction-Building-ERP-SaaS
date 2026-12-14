<?php

namespace App\Notifications;

use App\Models\SubscriptionPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly SubscriptionPayment $payment) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Payment Approved - '.$this->payment->receipt_number)
            ->line("Your payment {$this->payment->payment_reference} ({$this->payment->currency} {$this->payment->amount}) has been approved.")
            ->action('View Receipt', url('/app/billing/payments/'.$this->payment->id.'/receipt'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'tenant_id' => $this->payment->tenant_id,
            'payment_reference' => $this->payment->payment_reference,
            'receipt_number' => $this->payment->receipt_number,
            'amount' => $this->payment->amount,
        ];
    }
}
