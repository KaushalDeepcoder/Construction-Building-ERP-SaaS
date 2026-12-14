<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SiteBudgetAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $tenantId,
        public readonly string $siteName,
        public readonly string $costHead,
        public readonly float $allocatedAmount,
        public readonly float $spentAmount
    ) {}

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
            ->subject("Site Budget Alert: {$this->siteName} ({$this->costHead})")
            ->line("Spent {$this->spentAmount} of {$this->allocatedAmount} allocated for {$this->costHead} at {$this->siteName}.");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'site_name' => $this->siteName,
            'cost_head' => $this->costHead,
            'allocated_amount' => $this->allocatedAmount,
            'spent_amount' => $this->spentAmount,
        ];
    }
}
