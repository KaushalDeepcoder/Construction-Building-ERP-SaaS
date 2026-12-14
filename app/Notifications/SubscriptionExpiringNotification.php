<?php

namespace App\Notifications;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionExpiringNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Subscription $subscription) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $endDate = ($this->subscription->trial_ends_at ?? $this->subscription->ends_at)?->format('Y-m-d');

        return (new MailMessage())
            ->subject('Subscription Expiring Soon')
            ->line("Your subscription ({$this->subscription->plan?->name}) is expiring on {$endDate}.")
            ->action('Renew Subscription', url('/app/billing'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'tenant_id' => $this->subscription->tenant_id,
            'subscription_id' => $this->subscription->id,
            'message' => 'Your subscription is expiring soon.',
            'ends_at' => ($this->subscription->trial_ends_at ?? $this->subscription->ends_at)?->toDateString(),
        ];
    }
}
