<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\ErpPayment;
use App\Models\Expense;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SiteBudget;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Models\Wastage;
use App\Services\Erp\PurchaseToOrderService;
use App\Services\Erp\SiteStockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ErpLedgerService
{
    public function adjustStock(int $tenantId, int $warehouseId, int $productId, float $delta): void
    {
        $stock = InventoryStock::query()->firstOrCreate(
            ['tenant_id' => $tenantId, 'warehouse_id' => $warehouseId, 'product_id' => $productId],
            ['quantity' => 0]
        );

        $newQty = (float) $stock->quantity + $delta;
        if ($newQty < 0) {
            $product = Product::query()->find($productId);
            throw ValidationException::withMessages([
                'stock' => "Insufficient stock for {$product?->name} in selected warehouse.",
            ]);
        }

        $stock->update(['quantity' => $newQty]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordPurchase(int $tenantId, array $data, int $userId): Purchase
    {
        return DB::transaction(function () use ($tenantId, $data, $userId): Purchase {
            $items = $data['items'] ?? [[
                'product_id' => $data['product_id'],
                'quantity' => $data['quantity'],
                'unit_price' => $data['unit_price'],
            ]];

            $subtotal = 0.0;
            foreach ($items as $item) {
                $subtotal += round((float) $item['quantity'] * (float) $item['unit_price'], 2);
            }
            $subtotal = round($subtotal, 2);

            $otherCharges = round((float) ($data['other_charges'] ?? 0), 2);
            $vatPercent = round((float) ($data['vat_percent'] ?? 0), 2);
            $tax = isset($data['tax_amount'])
                ? round((float) $data['tax_amount'], 2)
                : round($subtotal * ($vatPercent / 100), 2);
            $total = round($subtotal + $otherCharges + $tax, 2);

            $currency = strtoupper(trim((string) ($data['currency'] ?? 'USD'))) ?: 'USD';
            $exchangeRate = (float) ($data['exchange_rate'] ?? 1.0);
            if ($exchangeRate <= 0) {
                $exchangeRate = 1.0;
            }

            $warehouseId = $data['warehouse_id'] ?? Warehouse::query()->value('id');

            $purchase = Purchase::create([
                'company_id' => $data['company_id'] ?? null,
                'reference_no' => $data['reference_no'],
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $warehouseId,
                'site_id' => $data['site_id'] ?? null,
                'purchase_date' => $data['purchase_date'],
                'subtotal' => $subtotal,
                'other_charges' => $otherCharges,
                'other_charges_note' => $data['other_charges_note'] ?? null,
                'vat_percent' => $vatPercent,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'currency' => $currency,
                'exchange_rate' => $exchangeRate,
                'base_currency_code' => $data['base_currency_code'] ?? app(CompanyContext::class)->getCompany()?->default_currency_code,
                'base_currency_amount' => round($total * $exchangeRate, 2),
                'status' => 'received',
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            foreach ($items as $item) {
                $qty = (float) $item['quantity'];
                $price = (float) $item['unit_price'];
                $lineTotal = round($qty * $price, 2);

                $purchaseItem = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'line_total' => $lineTotal,
                ]);

                if (! empty($data['site_id'])) {
                    $product = Product::query()->findOrFail($item['product_id']);
                    app(SiteStockService::class)->change(
                        (int) $data['site_id'],
                        (int) $item['product_id'],
                        $product->purchaseQtyToStock($qty),
                        'in',
                        (string) ($item['stock_location'] ?? 'main'),
                        $purchaseItem,
                        $userId,
                        "Purchase #{$purchase->reference_no} received"
                    );
                } elseif ($warehouseId) {
                    $this->adjustStock($tenantId, (int) $warehouseId, (int) $item['product_id'], $qty);
                }
            }

            Supplier::query()->whereKey($data['supplier_id'])->increment('current_balance', $purchase->toDefaultAmount($total));

            app(PurchaseToOrderService::class)->syncForPurchase($purchase);

            return $purchase->fresh(['generatedOrder', 'items.product']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordPurchaseReturn(int $tenantId, array $data): PurchaseReturn
    {
        return DB::transaction(function () use ($tenantId, $data): PurchaseReturn {
            $qty = (float) $data['quantity'];
            $price = (float) $data['unit_price'];
            $total = round($qty * $price, 2);

            $this->adjustStock($tenantId, (int) $data['warehouse_id'], (int) $data['product_id'], -$qty);

            $return = PurchaseReturn::create([
                'reference_no' => $data['reference_no'],
                'purchase_id' => $data['purchase_id'] ?? null,
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'product_id' => $data['product_id'],
                'quantity' => $qty,
                'unit_price' => $price,
                'total_amount' => $total,
                'return_date' => $data['return_date'],
                'reason' => $data['reason'] ?? null,
            ]);

            Supplier::query()->whereKey($data['supplier_id'])->decrement('current_balance', $total);

            return $return;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordSale(int $tenantId, array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($tenantId, $data, $userId): Sale {
            $qty = (float) $data['quantity'];
            $price = (float) $data['unit_price'];
            $subtotal = round($qty * $price, 2);
            $tax = round((float) ($data['tax_amount'] ?? 0), 2);
            $total = round($subtotal + $tax, 2);

            $this->adjustStock($tenantId, (int) $data['warehouse_id'], (int) $data['product_id'], -$qty);

            $sale = Sale::create([
                'reference_no' => $data['reference_no'],
                'customer_id' => $data['customer_id'],
                'warehouse_id' => $data['warehouse_id'],
                'site_id' => $data['site_id'] ?? null,
                'sale_date' => $data['sale_date'],
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'status' => 'confirmed',
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            SaleItem::create([
                'sale_id' => $sale->id,
                'product_id' => $data['product_id'],
                'quantity' => $qty,
                'unit_price' => $price,
                'line_total' => $subtotal,
            ]);

            Customer::query()->whereKey($data['customer_id'])->increment('current_balance', $total);

            return $sale;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordSaleReturn(int $tenantId, array $data): SaleReturn
    {
        return DB::transaction(function () use ($tenantId, $data): SaleReturn {
            $qty = (float) $data['quantity'];
            $price = (float) $data['unit_price'];
            $total = round($qty * $price, 2);

            $this->adjustStock($tenantId, (int) $data['warehouse_id'], (int) $data['product_id'], $qty);

            $return = SaleReturn::create([
                'reference_no' => $data['reference_no'],
                'sale_id' => $data['sale_id'] ?? null,
                'customer_id' => $data['customer_id'],
                'warehouse_id' => $data['warehouse_id'],
                'product_id' => $data['product_id'],
                'quantity' => $qty,
                'unit_price' => $price,
                'total_amount' => $total,
                'return_date' => $data['return_date'],
                'reason' => $data['reason'] ?? null,
            ]);

            Customer::query()->whereKey($data['customer_id'])->decrement('current_balance', $total);

            return $return;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordWastage(int $tenantId, array $data): Wastage
    {
        return DB::transaction(function () use ($tenantId, $data): Wastage {
            $qty = (float) $data['quantity'];
            $warehouseId = $data['warehouse_id'] ?? Warehouse::query()->value('id');
            if ($warehouseId) {
                $this->adjustStock($tenantId, (int) $warehouseId, (int) $data['product_id'], -$qty);
            }

            $product = Product::query()->find($data['product_id']);
            $estimatedCost = round($qty * (float) ($product?->purchase_price ?? 0), 2);

            return Wastage::create([
                'warehouse_id' => $warehouseId,
                'site_id' => $data['site_id'] ?? null,
                'product_id' => $data['product_id'],
                'quantity' => $qty,
                'estimated_cost' => $estimatedCost,
                'wastage_date' => $data['wastage_date'],
                'reason' => $data['reason'] ?? null,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordExpense(array $data): Expense
    {
        return DB::transaction(function () use ($data): Expense {
            $amount = (float) $data['amount'];
            $rate = (float) ($data['exchange_rate'] ?? 1.0);
            if ($rate <= 0) {
                $rate = 1.0;
            }
            $defaultAmount = isset($data['default_amount'])
                ? round((float) $data['default_amount'], 2)
                : round($amount * $rate, 2);

            $data['currency'] = strtoupper(trim((string) ($data['currency'] ?? 'USD'))) ?: 'USD';
            $data['exchange_rate'] = $rate;
            $data['default_amount'] = $defaultAmount;

            $expense = Expense::create($data);

            if (! empty($data['bank_account_id'])) {
                BankAccount::query()->whereKey($data['bank_account_id'])->decrement('current_balance', $defaultAmount);
            }

            if (! empty($data['site_id'])) {
                SiteBudget::query()
                    ->where('site_id', $data['site_id'])
                    ->where('cost_head', $data['category'])
                    ->increment('spent_amount', $defaultAmount);
            }

            return $expense;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(array $data): ErpPayment
    {
        return DB::transaction(function () use ($data): ErpPayment {
            $amount = (float) $data['amount'];
            $direction = $data['party_type'] === 'customer' ? 'inflow' : 'outflow';

            $payment = ErpPayment::create($data + ['direction' => $direction]);

            if ($data['party_type'] === 'customer' && ! empty($data['customer_id'])) {
                Customer::query()->whereKey($data['customer_id'])->decrement('current_balance', $amount);
                if (! empty($data['bank_account_id'])) {
                    BankAccount::query()->whereKey($data['bank_account_id'])->increment('current_balance', $amount);
                }
            } elseif ($data['party_type'] === 'supplier' && ! empty($data['supplier_id'])) {
                Supplier::query()->whereKey($data['supplier_id'])->decrement('current_balance', $amount);
                if (! empty($data['bank_account_id'])) {
                    BankAccount::query()->whereKey($data['bank_account_id'])->decrement('current_balance', $amount);
                }
            }

            return $payment;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function transferStock(int $tenantId, array $data, int $userId): WarehouseTransfer
    {
        return DB::transaction(function () use ($tenantId, $data, $userId): WarehouseTransfer {
            $qty = (float) $data['quantity'];

            $this->adjustStock($tenantId, (int) $data['from_warehouse_id'], (int) $data['product_id'], -$qty);
            $this->adjustStock($tenantId, (int) $data['to_warehouse_id'], (int) $data['product_id'], $qty);

            return WarehouseTransfer::create([
                'reference_no' => $data['reference_no'],
                'from_warehouse_id' => $data['from_warehouse_id'],
                'to_warehouse_id' => $data['to_warehouse_id'],
                'product_id' => $data['product_id'],
                'quantity' => $qty,
                'transfer_date' => $data['transfer_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);
        });
    }
}
