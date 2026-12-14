<?php

namespace App\Jobs;

use App\Models\Subscription;
use App\Models\User;
use App\Notifications\SubscriptionExpiringNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class SendSubscriptionExpiryRemindersJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $daysBefore = 3) {}

    public function handle(): void
    {
        $now = now();
        $threshold = $now->copy()->addDays($this->daysBefore);

        $expiring = Subscription::withoutTenantScope()
            ->with('plan')
            ->where(function ($query) use ($now, $threshold): void {
                $query->where('status', 'trial')
                    ->whereBetween('trial_ends_at', [$now, $threshold]);
            })
            ->orWhere(function ($query) use ($now, $threshold): void {
                $query->where('status', 'active')
                    ->whereBetween('ends_at', [$now, $threshold]);
            })
            ->get();

        foreach ($expiring as $subscription) {
            $users = User::query()
                ->where('tenant_id', $subscription->tenant_id)
                ->where('status', 'active')
                ->get();

            if ($users->isNotEmpty()) {
                Notification::send($users, new SubscriptionExpiringNotification($subscription));
            }
        }
    }
}
