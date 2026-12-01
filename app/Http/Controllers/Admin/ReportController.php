<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AvailabilityStatus;
use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProcurementStatus;
use App\Enums\QuotationStatus;
use App\Enums\RfqStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Fulfillment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProcurementRecord;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Refund;
use App\Models\Rfq;
use App\Support\Money;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reports & analytics with CSV export (PRD §6.14). */
class ReportController extends Controller
{
    private const PAID = [OrderStatus::PAYMENT_CONFIRMED, OrderStatus::PROCESSING, OrderStatus::PROCUREMENT_PENDING, OrderStatus::READY_FOR_DISPATCH, OrderStatus::SHIPPED, OrderStatus::DELIVERED, OrderStatus::REFUNDED];

    public function index(Request $request): Response
    {
        $this->authorize('reports.view');
        [$from, $to] = $this->range($request);

        $paidOrders = Order::query()->whereIn('status', self::PAID)->whereBetween('paid_at', [$from, $to])->get(['id', 'total', 'refunded_total', 'paid_at', 'discount_total']);
        $sum = fn ($rows, $col) => $rows->sum(fn ($r) => Money::toMinor($r->{$col}));

        $daily = collect(CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()))->map(function (Carbon $day) use ($paidOrders, $sum) {
            $rows = $paidOrders->filter(fn ($o) => $o->paid_at->isSameDay($day));

            return ['date' => $day->toDateString(), 'orders' => $rows->count(), 'revenue' => Money::fromMinor($sum($rows, 'total'))];
        })->values();

        $items = OrderItem::query()->whereHas('order', fn ($q) => $q->whereIn('status', self::PAID)->whereBetween('paid_at', [$from, $to]))
            ->with('product:id,category_id')->get(['product_id', 'name', 'quantity', 'line_total']);

        $categoryNames = Category::query()->get(['id', 'name', 'parent_id'])->keyBy('id');
        $rootName = function (?string $categoryId) use ($categoryNames) {
            $c = $categoryNames->get($categoryId);

            return $c ? ($c->parent_id ? $categoryNames->get($c->parent_id)?->name : $c->name) : 'Custom / quoted';
        };

        return Inertia::render('admin/reports', [
            'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'sales' => [
                'orders' => $paidOrders->count(),
                'revenue' => Money::fromMinor($sum($paidOrders, 'total')),
                'refunded' => Money::fromMinor(Refund::query()->where('status', 'PROCESSED')->whereBetween('processed_at', [$from, $to])->get()->sum(fn ($r) => Money::toMinor($r->amount))),
                'discounts' => Money::fromMinor($sum($paidOrders, 'discount_total')),
                'average_order' => $paidOrders->count() ? Money::fromMinor(intdiv($sum($paidOrders, 'total'), $paidOrders->count())) : '0.00',
                'daily' => $daily,
                'by_category' => $items->groupBy(fn ($i) => $rootName($i->product?->category_id))
                    ->map(fn ($g, $name) => ['name' => $name, 'units' => $g->sum('quantity'), 'revenue' => Money::fromMinor($g->sum(fn ($i) => Money::toMinor($i->line_total)))])
                    ->sortByDesc(fn ($r) => Money::toMinor($r['revenue']))->values(),
                'top_products' => $items->groupBy('name')
                    ->map(fn ($g, $name) => ['name' => $name, 'units' => $g->sum('quantity'), 'revenue' => Money::fromMinor($g->sum(fn ($i) => Money::toMinor($i->line_total)))])
                    ->sortByDesc(fn ($r) => Money::toMinor($r['revenue']))->take(10)->values(),
            ],
            'orders' => [
                'by_status' => collect(OrderStatus::cases())->map(fn ($s) => ['status' => $s->value, 'count' => Order::query()->where('status', $s)->whereBetween('created_at', [$from, $to])->count()]),
                'payment' => collect(PaymentStatus::cases())->map(fn ($s) => ['status' => $s->value, 'count' => Order::query()->where('payment_status', $s)->whereBetween('created_at', [$from, $to])->count()]),
            ],
            'inventory' => [
                'stock_value' => Money::fromMinor(Product::query()->where('source', 'NEMTEK_OWNED')->get(['stock_quantity', 'cost_price'])->sum(fn ($p) => $p->stock_quantity * Money::toMinor($p->cost_price))),
                'low_stock' => Product::query()->whereIn('availability', [AvailabilityStatus::LOW_STOCK, AvailabilityStatus::OUT_OF_STOCK])->count(),
                'by_availability' => collect(AvailabilityStatus::cases())->map(fn ($s) => ['status' => $s->value, 'count' => Product::query()->where('availability', $s)->count()]),
            ],
            'procurement' => [
                'open' => ProcurementRecord::query()->whereIn('status', [ProcurementStatus::DRAFT, ProcurementStatus::ORDERED])->count(),
                'received' => ProcurementRecord::query()->where('status', ProcurementStatus::RECEIVED)->whereBetween('received_at', [$from, $to])->count(),
                'avg_lead_days' => round((float) ProcurementRecord::query()->where('status', ProcurementStatus::RECEIVED)->whereBetween('received_at', [$from, $to])->whereNotNull('ordered_at')->get(['ordered_at', 'received_at'])->avg(fn ($r) => $r->ordered_at->diffInHours($r->received_at) / 24), 1),
                'spend' => Money::fromMinor(ProcurementRecord::query()->where('status', ProcurementStatus::RECEIVED)->whereBetween('received_at', [$from, $to])->get(['quantity', 'unit_cost'])->sum(fn ($r) => $r->quantity * Money::toMinor($r->unit_cost))),
            ],
            'fulfillment' => collect(FulfillmentStatus::cases())->map(fn ($s) => ['status' => $s->value, 'count' => Fulfillment::query()->where('status', $s)->count()]),
            'rfq' => [
                'submitted' => Rfq::query()->whereBetween('created_at', [$from, $to])->count(),
                'quoted' => Quotation::query()->whereNotNull('sent_at')->whereBetween('sent_at', [$from, $to])->count(),
                'accepted' => Quotation::query()->where('status', QuotationStatus::ACCEPTED)->whereBetween('responded_at', [$from, $to])->count(),
                'open' => Rfq::query()->whereIn('status', [RfqStatus::SUBMITTED, RfqStatus::UNDER_REVIEW])->count(),
            ],
        ]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        $this->authorize('reports.view');
        [$from, $to] = $this->range($request);

        [$headers, $rows] = match ($report) {
            'orders' => [
                ['Reference', 'Placed', 'Paid', 'Customer email', 'Status', 'Payment', 'Subtotal', 'Discount', 'Delivery', 'Total', 'Refunded'],
                Order::query()->whereBetween('created_at', [$from, $to])->oldest()->cursor()->map(fn (Order $o) => [
                    $o->reference, $o->created_at->toDateTimeString(), $o->paid_at?->toDateTimeString(), $o->contact_email, $o->status->value,
                    $o->payment_status->value, $o->subtotal, $o->discount_total, $o->delivery_fee, $o->total, $o->refunded_total,
                ]),
            ],
            'inventory' => [
                ['SKU', 'Product', 'Source', 'Availability', 'On hand', 'Reserved', 'Cost', 'Price', 'Lead time (days)'],
                Product::query()->orderBy('sku')->cursor()->map(fn (Product $p) => [
                    $p->sku, $p->name, $p->source->value, $p->availability->value, $p->stock_quantity, $p->reserved_quantity, $p->cost_price, $p->price, $p->lead_time_days,
                ]),
            ],
            'procurement' => [
                ['Reference', 'Supplier', 'Description', 'Qty', 'Unit cost', 'Status', 'Ordered', 'Received'],
                ProcurementRecord::query()->with('supplier:id,name')->whereBetween('created_at', [$from, $to])->oldest()->cursor()->map(fn (ProcurementRecord $r) => [
                    $r->reference, $r->supplier?->name, $r->description, $r->quantity, $r->unit_cost, $r->status->value, $r->ordered_at?->toDateString(), $r->received_at?->toDateString(),
                ]),
            ],
            default => abort(404),
        };

        $filename = "nemart-{$report}-{$from->toDateString()}-to-{$to->toDateString()}.csv";

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                // Neutralise spreadsheet formula injection.
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $row));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(Request $request): array
    {
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        $from = $request->date('from')?->startOfDay() ?? $to->copy()->subDays(29)->startOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366)->startOfDay();
        }

        return [$from, $to];
    }
}
