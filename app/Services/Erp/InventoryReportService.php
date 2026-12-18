<?php

namespace App\Services\Erp;

use App\Models\Company;
use App\Models\InventoryStock;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Site;
use App\Models\SiteStockBalance;
use App\Models\SiteStockTransfer;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;
use App\Models\WastageItem;
use App\Models\OrderReturnItem;
use App\Services\CompanyContext;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Shared Phase 1 inventory report queries for screens and downloads. */
class InventoryReportService
{
    public const REPORTS = [
        'stock' => 'Stock Report', 'site-stock' => 'Site-wise Stock Report',
        'site-products' => 'Site Products Report', 'current-stock' => 'Current Stock Report',
        'low-stock' => 'Low Stock Report', 'product-stock' => 'Product-wise Stock Report',
        'category-stock' => 'Category-wise Stock Report', 'stock-history' => 'Stock Movement / Stock History',
        'stock-transfers' => 'Stock Transfer Report', 'most-ordered' => 'Most Ordered Material Report',
        'wastage-return' => 'Wastage & Return Report',
    ];

    public function rows(string $report, array $filters, Company $company, array $siteIds): Collection
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        $productIds = $this->productQuery($filters, $company)->pluck('products.id');
        if ($productIds->isEmpty()) return collect();
        $allCompanySiteCount = Site::query()->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->count();
        $canUseCompanyStockFallback = count($siteIds) >= $allCompanySiteCount;

        if ($report === 'stock-history') return $this->movementRows($filters, $productIds, $siteIds);
        if ($report === 'stock-transfers') return $this->transferRows($filters, $productIds, $siteIds);
        if ($report === 'wastage-return') return $this->wastageReturnRows($filters, $productIds, $siteIds);
        if ($report === 'most-ordered') return $this->mostOrderedRows($filters, $productIds, $siteIds);
        if ($report === 'site-products') return $this->siteProductRows($filters, $productIds, $siteIds, $company);
        if ($report === 'site-stock') return $this->siteStockRows($filters, $productIds, $siteIds, $company);

        $products = Product::query()->with([
            'category'=>fn($q)=>$q->where('tenant_id',$company->tenant_id)->where('company_id',$company->id),
            'unit'=>fn($q)=>$q->where('tenant_id',$company->tenant_id)->where('company_id',$company->id),
        ])->whereIn('id', $productIds)->orderBy('name')->get();
        $siteFilter = ! empty($filters['site_id']) ? (int) $filters['site_id'] : null;
        $siteBalances = SiteStockBalance::query()->whereIn('product_id', $productIds)
            ->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)
            ->when($siteFilter, fn ($q) => $q->where('site_id', $siteFilter))
            ->when(! empty($filters['location']), fn ($q) => $q->where('location', $filters['location']))
            ->when($siteFilter === null, fn ($q) => $q->whereIn('site_id', $siteIds))
            ->get()->groupBy('product_id');
        $warehouseBalances = InventoryStock::query()->whereIn('product_id', $productIds)
            ->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('warehouse_id', $filters['warehouse_id']))
            ->when($siteFilter === null, fn ($q) => $q->whereHas('warehouse', fn ($w) => $w->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->where(fn ($s) => $s->whereNull('site_id')->orWhereIn('site_id', $siteIds))))
            ->get()->groupBy('product_id');
        $movementTotals = $this->movementTotals($filters, $productIds, $siteIds);

        $rows = $products->map(function (Product $product) use ($report, $filters, $siteFilter, $siteBalances, $warehouseBalances, $movementTotals, $canUseCompanyStockFallback) {
            $balances = $siteFilter !== null ? ($siteBalances[$product->id] ?? collect()) : collect();
            $siteQty = (float) $balances->sum('quantity');
            $warehouseQty = (float) ($warehouseBalances[$product->id] ?? collect())->sum('quantity');
            $current = $siteFilter !== null ? $siteQty : (!empty($filters['warehouse_id']) ? $warehouseQty : ($warehouseQty + $siteQty));
            if (!empty($filters['location']) && $siteFilter === null) $current = $siteQty + (float)($movementTotals[$product->id]['current_balance'] ?? 0);
            if ($canUseCompanyStockFallback && $siteFilter === null && empty($filters['location']) && !$siteBalances->has($product->id) && !$warehouseBalances->has($product->id)) $current = (float) $product->available_qty;
            $totals = $movementTotals[$product->id] ?? ['period_net'=>0.0,'after_net'=>0.0,'inward'=>0.0,'outward'=>0.0,'adjustment'=>0.0,'wastage'=>0.0,'returns'=>0.0];
            $closing = round($current - $totals['after_net'], 3);
            $opening = round($closing - $totals['period_net'], 3);
            $row = [
                'product_id' => $product->id, 'product' => $product->name, 'sku' => $product->sku,
                'category' => $product->category?->name, 'unit' => $product->unit?->short_name ?? $product->purchase_unit,
                'site' => $siteFilter ? Site::query()->whereKey($siteFilter)->value('name') : 'All permitted sites',
                'location' => !empty($filters['location']) ? $filters['location'] : 'All locations',
                'opening' => round($opening, 3), 'inward' => round($totals['inward'], 3),
                'outward' => round($totals['outward'], 3), 'adjustment' => round($totals['adjustment'], 3),
                'wastage' => round($totals['wastage'], 3), 'returns' => round($totals['returns'], 3),
                'closing' => $closing, 'available' => $closing,
                'valuation' => round($closing * (float) $product->purchase_price, 2),
                'threshold' => $product->low_stock_threshold,
                'status' => ((float) $product->low_stock_threshold > 0 && $closing <= (float) $product->low_stock_threshold) ? 'Low' : ($closing <= 0 ? 'Out of stock' : 'In stock'),
            ];
            return $row;
        });

        if ($report === 'low-stock') $rows = $rows->filter(fn ($row) => $row['status'] === 'Low');
        if ($report === 'current-stock') $rows = $rows->filter(fn ($row) => $row['available'] > 0);
        if (in_array($report, ['stock','current-stock','low-stock','product-stock','category-stock'], true)) {
            if (($filters['stock_status'] ?? '') === 'low') $rows = $rows->filter(fn ($row) => $row['status'] === 'Low');
            if (($filters['stock_status'] ?? '') === 'out') $rows = $rows->filter(fn ($row) => $row['available'] <= 0);
            if (($filters['stock_status'] ?? '') === 'in-stock') $rows = $rows->filter(fn ($row) => $row['available'] > 0 && $row['status'] !== 'Low');
        }
        if ($report === 'category-stock') $rows = $rows->groupBy('category')->map(fn ($items, $category) => $this->sumRows($items, ['category' => $category ?: 'Uncategorized']));
        return $rows->values();
    }

    private function siteStockRows(array $filters, $productIds, array $siteIds, Company $company): Collection
    {
        $balances = SiteStockBalance::query()->with([
            'site'=>fn($q)=>$q->whereIn('sites.id',$siteIds),
            'product'=>fn($q)=>$q->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->with([
                'category'=>fn($c)=>$c->where('tenant_id',$company->tenant_id)->where('company_id',$company->id),
                'unit'=>fn($u)=>$u->where('tenant_id',$company->tenant_id)->where('company_id',$company->id),
            ]),
        ])->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->whereIn('product_id',$productIds)->whereIn('site_id',$siteIds)->when(!empty($filters['site_id']),fn($q)=>$q->where('site_id',$filters['site_id']))->where('quantity','>',0)
            ->when(!empty($filters['location']),fn($q)=>$q->where('location',$filters['location']))->get();
        $movements = StockMovement::query()->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->where('status',true)
            ->whereIn('product_id',$productIds)->whereIn('site_id',$siteIds)->when(!empty($filters['site_id']),fn($q)=>$q->where('site_id',$filters['site_id']))->when(!empty($filters['location']),fn($q)=>$q->where('location',$filters['location']))
            ->orderBy('created_at')->orderBy('id')->get()->groupBy(fn($m)=>$m->site_id.'|'.$m->product_id.'|'.$m->location);
        return $balances->map(function($balance)use($movements,$filters){
            $qty=(float)$balance->quantity; $key=$balance->site_id.'|'.$balance->product_id.'|'.$balance->location;
            $periodNet=0.0; $afterNet=0.0; $inward=0.0; $outward=0.0; $adjustment=0.0; $wastage=0.0; $returns=0.0; $previous=0.0;
            foreach($movements[$key]??collect() as $movement){
                $after=(float)$movement->balance_after; $delta=round($after-$previous,3); $previous=$after; $date=$movement->created_at?->toDateString();
                if(($filters['from_date']??null)===null||($date!==null&&$date>=$filters['from_date'])){
                    if(($filters['to_date']??null)===null||($date!==null&&$date<=$filters['to_date'])){
                        $periodNet+=$delta;
                        if($movement->adjustment_type==='in')$inward+=(float)$movement->quantity; elseif($movement->adjustment_type==='out')$outward+=(float)$movement->quantity; else $adjustment+=$delta;
                        $ref=strtolower(class_basename((string)$movement->reference_type)); if(str_contains($ref,'wastage'))$wastage+=(float)$movement->quantity; if(str_contains($ref,'return'))$returns+=(float)$movement->quantity;
                    }
                } elseif(($filters['to_date']??null)!==null&&$date!==null&&$date>$filters['to_date'])$afterNet+=$delta;
            }
            $closing=round($qty-$afterNet,3); $opening=round($closing-$periodNet,3); $threshold=(float)($balance->product?->low_stock_threshold??0);
            $row=['product_id'=>$balance->product_id,'product'=>$balance->product?->name,'sku'=>$balance->product?->sku,'category'=>$balance->product?->category?->name,'unit'=>$balance->product?->unit?->short_name??$balance->product?->purchase_unit,'site'=>$balance->site?->name,'location'=>$balance->location,'opening'=>$opening,'inward'=>round($inward,3),'outward'=>round($outward,3),'adjustment'=>round($adjustment,3),'wastage'=>round($wastage,3),'returns'=>round($returns,3),'closing'=>$closing,'available'=>$closing,'valuation'=>round($closing*(float)$balance->product?->purchase_price,2),'threshold'=>$balance->product?->low_stock_threshold,'status'=>$threshold>0&&$closing<=$threshold?'Low':($closing<=0?'Out of stock':'In stock')];
            return $row;
        })->when(($filters['stock_status']??'')==='low',fn($rows)=>$rows->where('status','Low'))
            ->when(($filters['stock_status']??'')==='out',fn($rows)=>$rows->where('available','<=',0))
            ->when(($filters['stock_status']??'')==='in-stock',fn($rows)=>$rows->filter(fn($row)=>$row['available']>0&&$row['status']!=='Low'))
            ->values();
    }

    private function siteProductRows(array $filters, $productIds, array $siteIds, Company $company): Collection
    {
        $orders = OrderItem::query()->where('order_items.tenant_id',$company->tenant_id)->where('order_items.company_id',$company->id)
            ->join('orders',function($join) use($company){$join->on('orders.id','=','order_items.order_id')->where('orders.tenant_id',$company->tenant_id)->where('orders.company_id',$company->id);})
            ->whereIn('orders.site_id',$siteIds)->whereIn('order_items.product_id',$productIds)
            ->whereIn('orders.status',['approved','outfordelivery','delivered'])
            ->when(!empty($filters['site_id']),fn($q)=>$q->where('orders.site_id',$filters['site_id']))
            ->when(!empty($filters['warehouse_id']),fn($q)=>$q->where('order_items.warehouse_id',$filters['warehouse_id']))
            ->when(!empty($filters['location']),fn($q)=>$q->where('order_items.deduction_store',$filters['location']))
            ->when(!empty($filters['from_date']),fn($q)=>$q->whereDate('orders.created_at','>=',$filters['from_date']))
            ->when(!empty($filters['to_date']),fn($q)=>$q->whereDate('orders.created_at','<=',$filters['to_date']))
            ->select('orders.site_id','order_items.product_id',DB::raw('MAX(COALESCE(order_items.quantity,0)) as ordered_qty'))
            ->groupBy('orders.site_id','order_items.product_id')->get();
        if ($orders->isEmpty()) return collect();

        $returns = OrderReturnItem::query()->where('order_return_items.tenant_id',$company->tenant_id)->where('order_return_items.company_id',$company->id)
            ->join('order_returns',function($join) use($company){$join->on('order_returns.id','=','order_return_items.order_return_id')->where('order_returns.tenant_id',$company->tenant_id)->where('order_returns.company_id',$company->id);})
            ->join('orders',function($join) use($company){$join->on('orders.id','=','order_returns.order_id')->where('orders.tenant_id',$company->tenant_id)->where('orders.company_id',$company->id);})
            ->whereIn('orders.site_id',$siteIds)->whereIn('orders.status',['approved','outfordelivery','delivered'])
            ->where('order_returns.status','approved')->whereIn('order_return_items.product_id',$productIds)
            ->when(!empty($filters['site_id']),fn($q)=>$q->where('orders.site_id',$filters['site_id']))
            ->when(!empty($filters['warehouse_id']),fn($q)=>$q->where('order_returns.warehouse_id',$filters['warehouse_id']))
            ->when(!empty($filters['location']),fn($q)=>$q->where('order_return_items.stock_location',$filters['location']))
            ->when(!empty($filters['from_date']),fn($q)=>$q->whereDate('order_returns.date','>=',$filters['from_date']))
            ->when(!empty($filters['to_date']),fn($q)=>$q->whereDate('order_returns.date','<=',$filters['to_date']))
            ->select('orders.site_id','order_return_items.product_id',DB::raw('SUM(COALESCE(order_return_items.return_quantity,0)) as returned_qty'))
            ->groupBy('orders.site_id','order_return_items.product_id')->get()->keyBy(fn($row)=>$row->site_id.'|'.$row->product_id);
        $siteNames = Site::query()->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->whereIn('id',$siteIds)->pluck('name','id');
        $productRows = Product::query()->with(['category'=>fn($q)=>$q->where('tenant_id',$company->tenant_id)->where('company_id',$company->id),'unit'=>fn($q)=>$q->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)])->whereIn('id',$productIds)->get()->keyBy('id');
        $balances = SiteStockBalance::query()->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->whereIn('site_id',$siteIds)->whereIn('product_id',$productIds)
            ->when(!empty($filters['location']),fn($q)=>$q->where('location',$filters['location']))->get()->groupBy(fn($b)=>$b->site_id.'|'.$b->product_id);
        return $orders->map(function($row)use($returns,$siteNames,$productRows,$balances){
            $key=$row->site_id.'|'.$row->product_id; $product=$productRows[$row->product_id]??null; $returned=(float)($returns[$key]->returned_qty??0); $ordered=(float)$row->ordered_qty; $balance=(float)($balances[$key]??collect())->sum('quantity');
            $threshold=(float)($product?->low_stock_threshold ?? 0);
            return ['product_id'=>(int)$row->product_id,'site'=>$siteNames[$row->site_id]??null,'product'=>$product?->name,'sku'=>$product?->sku,'category'=>$product?->category?->name,'unit'=>$product?->unit?->short_name ?? $product?->purchase_unit,'ordered_qty'=>$ordered,'returned_qty'=>$returned,'net_usage_qty'=>max(0.0,round($ordered-$returned,3)),'available_qty'=>$balance,'status'=>$threshold>0 && $balance<=$threshold?'Low':($balance<=0?'Out of stock':'In stock')];
        })->filter(fn($row)=>$row['net_usage_qty']>0)
            ->when(($filters['stock_status']??'')==='low',fn($rows)=>$rows->where('status','Low'))
            ->when(($filters['stock_status']??'')==='out',fn($rows)=>$rows->where('available_qty','<=',0))
            ->when(($filters['stock_status']??'')==='in-stock',fn($rows)=>$rows->filter(fn($row)=>$row['available_qty']>0&&$row['status']!=='Low'))
            ->values();
    }

    public function productQuery(array $filters, Company $company): Builder
    {
        return Product::query()->where('products.tenant_id', $company->tenant_id)->where('products.company_id', $company->id)
            ->when(!empty($filters['search']), function ($q) use ($filters,$company) { $s=trim($filters['search']); $q->where(fn($x)=>$x->where('products.name','like',"%$s%") ->orWhere('products.sku','like',"%$s%") ->orWhereHas('category',fn($c)=>$c->where('tenant_id',$company->tenant_id)->where('company_id',$company->id)->where('name','like',"%$s%"))); })
            ->when(!empty($filters['product_id']), fn($q)=>$q->where('products.id',$filters['product_id']))
            ->when(!empty($filters['category_id']), fn($q)=>$q->where('products.category_id',$filters['category_id']))
            ->when(!empty($filters['unit_type']), fn($q)=>$q->where(fn($unit)=>$unit->whereHas('unit',fn($u)=>$u->where('short_name',$filters['unit_type'])->orWhere('name',$filters['unit_type']))->orWhere('products.purchase_unit',$filters['unit_type'])))
            ->when(isset($filters['product_type']) && $filters['product_type'] !== '', fn($q)=>$q->where('products.is_product',(int)$filters['product_type']))
            ->when(!empty($filters['stock_status']) && $filters['stock_status']==='low', fn($q)=>$q->where('products.low_stock_threshold','>',0))
            ->when(!empty($filters['warehouse_id']), fn($q)=>$q->whereExists(fn($s)=>$s->selectRaw('1')->from('inventory_stocks')->whereColumn('inventory_stocks.product_id','products.id')->where('inventory_stocks.warehouse_id',$filters['warehouse_id'])));
    }

    private function movementQuery(array $filters, $productIds, array $siteIds)
    {
        return StockMovement::query()->with(['product.category','site','warehouse'])
            ->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',app(CompanyContext::class)->getCompanyId())
            ->whereIn('product_id',$productIds)->where('status',true)
            ->whereHas('product',fn($q)=>$q->where('tenant_id',app(TenantContext::class)->getTenantId()))
            ->when(!empty($filters['site_id']),fn($q)=>$q->where('site_id',$filters['site_id']))
            ->where(function($q) use($siteIds,$filters){ $q->whereNull('site_id')->when(empty($filters['site_id']),fn($x)=>$x->whereNull('site_id'))->orWhereIn('site_id',$siteIds); })
            ->where(function($q) use($siteIds) { $q->whereNull('warehouse_id')->orWhereHas('warehouse',fn($w)=>$w->where(fn($s)=>$s->whereNull('site_id')->orWhereIn('site_id',$siteIds))); })
            ->when(!empty($filters['location']),fn($q)=>$q->where('location',$filters['location']))
            ->when(!empty($filters['warehouse_id']),fn($q)=>$q->where('warehouse_id',$filters['warehouse_id']))
            ->when(!empty($filters['from_date']),fn($q)=>$q->whereDate('created_at','>=',$filters['from_date']))
            ->when(!empty($filters['to_date']),fn($q)=>$q->whereDate('created_at','<=',$filters['to_date']));
    }

    private function movementTotals(array $filters, $productIds, array $siteIds): Collection
    {
        $from = $filters['from_date'] ?? null;
        $to = $filters['to_date'] ?? null;
        $allFilters = array_diff_key($filters, array_flip(['from_date','to_date']));
        $streams = $this->movementQuery($allFilters, $productIds, $siteIds)->orderBy('created_at')->orderBy('id')->get()
            ->groupBy(fn($m) => $m->product_id.'|'.($m->warehouse_id ?? 'w0').'|'.($m->site_id ?? 's0').'|'.$m->location);
        $totals = [];
        foreach ($streams as $stream) {
            $previous = 0.0;
            $lastBalance = 0.0;
            foreach ($stream as $movement) {
                $after = (float) $movement->balance_after;
                $delta = round($after - $previous, 3);
                $previous = $after;
                $lastBalance = $after;
                $id = (int) $movement->product_id;
                $totals[$id] ??= ['period_net'=>0.0,'after_net'=>0.0,'current_balance'=>0.0,'inward'=>0.0,'outward'=>0.0,'adjustment'=>0.0,'wastage'=>0.0,'returns'=>0.0];
                $date = $movement->created_at?->toDateString();
                if (($from === null || ($date !== null && $date >= $from)) && ($to === null || ($date !== null && $date <= $to))) {
                        if ($movement->adjustment_type === 'in') $totals[$id]['inward'] += (float)$movement->quantity;
                        elseif ($movement->adjustment_type === 'out') $totals[$id]['outward'] += (float)$movement->quantity;
                        else $totals[$id]['adjustment'] += $delta;
                        $totals[$id]['period_net'] += $delta;
                        $ref = strtolower(class_basename((string)$movement->reference_type));
                        if (str_contains($ref, 'wastage')) $totals[$id]['wastage'] += (float)$movement->quantity;
                        if (str_contains($ref, 'return')) $totals[$id]['returns'] += (float)$movement->quantity;
                } elseif ($to !== null && $date !== null && $date > $to) $totals[$id]['after_net'] += $delta;
            }
            if ($stream->isNotEmpty()) $totals[(int)$stream->first()->product_id]['current_balance'] += $lastBalance;
        }
        return collect($totals);
    }

    private function movementRows(array $filters, $productIds, array $siteIds): Collection
    {
        return $this->movementQuery($filters,$productIds,$siteIds)->latest('created_at')->limit(10000)->get()->map(fn($m)=>['date'=>$m->created_at?->format('Y-m-d'),'product'=>$m->product?->name,'sku'=>$m->product?->sku,'category'=>$m->product?->category?->name,'unit'=>$m->product?->unit?->short_name,'site'=>$m->site?->name,'location'=>$m->location,'type'=>$m->adjustment_type,'quantity'=>(float)$m->quantity,'balance'=>(float)$m->balance_after,'reference'=>$m->name ?: class_basename((string)$m->reference_type),'notes'=>$m->notes]);
    }

    private function transferRows(array $filters, $productIds, array $siteIds): Collection
    {
        $siteTransfers = SiteStockTransfer::query()->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',app(CompanyContext::class)->getCompanyId())
            ->with([
                'fromSite'=>fn($q)=>$q->whereIn('sites.id',$siteIds),
                'toSite'=>fn($q)=>$q->whereIn('sites.id',$siteIds),
                'items'=>fn($q)=>$q->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',app(CompanyContext::class)->getCompanyId())->whereIn('product_id',$productIds)->when(!empty($filters['location']),fn($i)=>$i->where('location',$filters['location']))->with(['product'=>fn($p)=>$p->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',app(CompanyContext::class)->getCompanyId())]),
            ])
            ->whereHas('items',fn($q)=>$q->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',app(CompanyContext::class)->getCompanyId())->whereIn('product_id',$productIds)->when(!empty($filters['location']),fn($i)=>$i->where('location',$filters['location'])))
            ->when(!empty($filters['warehouse_id']),fn($q)=>$q->whereRaw('1 = 0'))
            ->whereIn('from_site_id',$siteIds)->whereIn('to_site_id',$siteIds)
            ->when(!empty($filters['site_id']),fn($q)=>$q->where(fn($x)=>$x->where('from_site_id',$filters['site_id'])->orWhere('to_site_id',$filters['site_id'])))
            ->when(!empty($filters['from_date']),fn($q)=>$q->whereDate('transfer_date','>=',$filters['from_date']))->when(!empty($filters['to_date']),fn($q)=>$q->whereDate('transfer_date','<=',$filters['to_date']))
            ->latest('transfer_date')->limit(10000)->get()->flatMap(fn($t)=>$t->items->whereIn('product_id',$productIds)->when(!empty($filters['location']),fn($items)=>$items->where('location',$filters['location']))->map(fn($i)=>['date'=>$t->transfer_date?->format('Y-m-d'),'reference'=>$t->reference_no,'status'=>$t->status,'from_site'=>$t->fromSite?->name,'to_site'=>$t->toSite?->name,'product'=>$i->product?->name,'sku'=>$i->product?->sku,'location'=>$i->location,'quantity'=>(float)$i->quantity,'received_quantity'=>$i->received_quantity===null?null:(float)$i->received_quantity]));
        $warehouseIds = Warehouse::query()->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',app(CompanyContext::class)->getCompanyId())
            ->where(fn($q)=>$q->whereNull('site_id')->orWhereIn('site_id',$siteIds))
            ->when(!empty($filters['site_id']),fn($q)=>$q->where(fn($s)=>$s->whereNull('site_id')->orWhere('site_id',$filters['site_id'])))->pluck('id');
        $warehouseTransfers = WarehouseTransfer::query()->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',app(CompanyContext::class)->getCompanyId())
            ->whereIn('product_id',$productIds)->whereIn('from_warehouse_id',$warehouseIds)->whereIn('to_warehouse_id',$warehouseIds)
            ->when(!empty($filters['warehouse_id']),fn($q)=>$q->where(fn($x)=>$x->where('from_warehouse_id',$filters['warehouse_id'])->orWhere('to_warehouse_id',$filters['warehouse_id'])))
            ->when(!empty($filters['site_id']),fn($q)=>$q->where(fn($x)=>$x->where('from_site_id',$filters['site_id'])->orWhere('to_site_id',$filters['site_id'])->orWhereHas('fromWarehouse',fn($w)=>$w->where('site_id',$filters['site_id']))->orWhereHas('toWarehouse',fn($w)=>$w->where('site_id',$filters['site_id']))))
            ->when(!empty($filters['from_date']),fn($q)=>$q->whereDate('transfer_date','>=',$filters['from_date']))->when(!empty($filters['to_date']),fn($q)=>$q->whereDate('transfer_date','<=',$filters['to_date']))
            ->with(['product'=>fn($q)=>$q->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',app(CompanyContext::class)->getCompanyId()),'fromWarehouse'=>fn($q)=>$q->whereIn('warehouses.id',$warehouseIds),'toWarehouse'=>fn($q)=>$q->whereIn('warehouses.id',$warehouseIds),'fromSite'=>fn($q)=>$q->whereIn('sites.id',$siteIds),'toSite'=>fn($q)=>$q->whereIn('sites.id',$siteIds)])
            ->latest('transfer_date')->limit(10000)->get()->map(fn($t)=>['date'=>$t->transfer_date?->format('Y-m-d'),'reference'=>$t->reference_no,'status'=>$t->transfer_status,'from_site'=>$t->fromSite?->name ?? $t->fromWarehouse?->site?->name,'to_site'=>$t->toSite?->name ?? $t->toWarehouse?->site?->name,'from_store'=>$t->fromWarehouse?->name,'to_store'=>$t->toWarehouse?->name,'product'=>$t->product?->name,'sku'=>$t->product?->sku,'location'=>null,'quantity'=>(float)$t->quantity,'received_quantity'=>null]);
        return $siteTransfers->merge($warehouseTransfers)->sortByDesc('date')->values();
    }

    private function wastageReturnRows(array $filters, $productIds, array $siteIds): Collection
    {
        $companyId = app(CompanyContext::class)->getCompanyId();
        $warehouseIds = Warehouse::query()->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',$companyId)
            ->where(fn($q)=>$q->whereNull('site_id')->orWhereIn('site_id',$siteIds))
            ->when(!empty($filters['warehouse_id']),fn($q)=>$q->whereKey($filters['warehouse_id']))->pluck('id');
        $scopeRecords = fn($q) => $q->where(function($scope) use($siteIds,$warehouseIds,$filters) {
            if (!empty($filters['site_id'])) $scope->where('site_id',$filters['site_id']);
            else $scope->whereIn('site_id',$siteIds)->orWhereIn('warehouse_id',$warehouseIds);
        });
        $w=WastageItem::query()->with(['product.category','wastage.site'])->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',$companyId)->whereIn('product_id',$productIds)->where('adjust_stock',true)
            ->when(!empty($filters['location']),fn($q)=>$q->where('stock_location',$filters['location']))
            ->whereHas('wastage',fn($q)=>$q->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',$companyId)->where(fn($x)=>$scopeRecords($x))->when(!empty($filters['from_date']),fn($x)=>$x->whereDate('wastage_date','>=',$filters['from_date']))->when(!empty($filters['to_date']),fn($x)=>$x->whereDate('wastage_date','<=',$filters['to_date'])))->get()->groupBy('product_id');
        $r=OrderReturnItem::query()->with(['product.category','orderReturn.site'])->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',$companyId)->whereIn('product_id',$productIds)->where('adjust_stock',true)
            ->when(!empty($filters['location']),fn($q)=>$q->where('stock_location',$filters['location']))
            ->whereHas('orderReturn',fn($q)=>$q->where('tenant_id',app(TenantContext::class)->getTenantId())->where('company_id',$companyId)->where(fn($x)=>$scopeRecords($x))->when(!empty($filters['from_date']),fn($x)=>$x->whereDate('date','>=',$filters['from_date']))->when(!empty($filters['to_date']),fn($x)=>$x->whereDate('date','<=',$filters['to_date'])))->get()->groupBy('product_id');
        return $w->keys()->merge($r->keys())->unique()->map(function($id)use($w,$r){$item=($w[$id]??$r[$id])->first();return ['product_id'=>$id,'product'=>$item->product?->name,'sku'=>$item->product?->sku,'category'=>$item->product?->category?->name,'wastage'=>(float)($w[$id]??collect())->sum('wastage_qty'),'returns'=>(float)($r[$id]??collect())->sum('return_quantity')];})->values();
    }

    private function mostOrderedRows(array $filters, $productIds, array $siteIds): Collection
    {
        return OrderItem::query()->where('order_items.tenant_id',app(TenantContext::class)->getTenantId())->where('order_items.company_id',app(CompanyContext::class)->getCompanyId())->join('orders','orders.id','=','order_items.order_id')->join('products','products.id','=','order_items.product_id')->where('orders.tenant_id',app(TenantContext::class)->getTenantId())->where('orders.company_id',app(CompanyContext::class)->getCompanyId())->whereIn('products.id',$productIds)->whereIn('orders.site_id',$siteIds)->whereNotIn('orders.status',['cancelled','rejected'])
            ->when(!empty($filters['site_id']),fn($q)=>$q->where('orders.site_id',$filters['site_id']))->when(!empty($filters['from_date']),fn($q)=>$q->whereDate('orders.created_at','>=',$filters['from_date']))->when(!empty($filters['to_date']),fn($q)=>$q->whereDate('orders.created_at','<=',$filters['to_date']))
            ->select('products.id as product_id','products.name as product','products.sku',DB::raw('SUM(order_items.quantity) as ordered_quantity'))->groupBy('products.id','products.name','products.sku')->orderByDesc('ordered_quantity')->limit(10000)->get()->map(fn($r)=>(array)$r);
    }

    private function sumRows(Collection $rows, array $base): array
    {
        foreach(['opening','inward','outward','adjustment','wastage','returns','closing','available','valuation'] as $key)$base[$key]=round((float)$rows->sum($key),3);
        return $base;
    }
}
