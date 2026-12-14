<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowStockAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $tenantId,
        public readonly string $productName,
        public readonly string $warehouseName,
        public readonly float $quantity,
        public readonly float $reorderLevel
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
            ->subject('Low Stock Alert: '.$this->productName)
            ->line("{$this->productName} in {$this->warehouseName} is at {$this->quantity} (reorder level: {$this->reorderLevel}).");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'product_name' => $this->productName,
            'warehouse_name' => $this->warehouseName,
            'quantity' => $this->quantity,
            'reorder_level' => $this->reorderLevel,
        ];
    }
}
