<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AvailabilityStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PublicationStatus;
use App\Enums\RfqStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Rfq;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $stockValue = Product::query()->where('source', 'NEMTEK_OWNED')->selectRaw('COALESCE(SUM(stock_quantity * price), 0) as v')->value('v');

        return Inertia::render('admin/dashboard', [
            'stats' => [
                'orders_to_fulfil' => Order::query()->whereIn('status', [OrderStatus::PAYMENT_CONFIRMED, OrderStatus::PROCESSING, OrderStatus::PROCUREMENT_PENDING, OrderStatus::READY_FOR_DISPATCH])->count(),
                'orders_awaiting_payment' => Order::query()->where('status', OrderStatus::PENDING_PAYMENT)->count(),
                'revenue_30d' => Money::fromMinor(Payment::query()->whereIn('status', [PaymentStatus::SUCCESS, PaymentStatus::PARTIALLY_REFUNDED])->where('verified_at', '>=', now()->subDays(30))->pluck('amount')->sum(fn ($a) => Money::toMinor($a))),
                'products_published' => Product::query()->where('publication_status', PublicationStatus::PUBLISHED)->count(),
                'products_draft' => Product::query()->where('publication_status', PublicationStatus::DRAFT)->count(),
                'low_stock' => Product::query()->whereIn('availability', [AvailabilityStatus::LOW_STOCK, AvailabilityStatus::OUT_OF_STOCK])->count(),
                'compliance_pending' => Product::query()->awaitingCompliance()->count(),
                'rfqs_open' => Rfq::query()->whereIn('status', [RfqStatus::SUBMITTED, RfqStatus::UNDER_REVIEW])->count(),
                'suppliers' => Supplier::query()->count(),
                'customers' => User::query()->where('is_staff', false)->count(),
                'stock_value' => number_format((float) $stockValue, 2, '.', ''),
            ],
            'availabilityBreakdown' => collect(AvailabilityStatus::cases())->map(fn ($s) => [
                'status' => $s->value, 'label' => $s->label(),
                'count' => Product::query()->where('availability', $s)->count(),
            ]),
            'categoryBreakdown' => Category::query()->roots()->orderBy('sort_order')->get(['id', 'name', 'slug'])
                ->map(fn ($c) => ['name' => $c->name, 'count' => Product::query()->whereIn('category_id', $c->selfAndChildIds())->count()]),
            'lowStock' => $user->can('inventory.view')
                ? Product::query()->whereIn('availability', [AvailabilityStatus::LOW_STOCK, AvailabilityStatus::OUT_OF_STOCK])
                    ->orderBy('stock_quantity')->limit(6)->get(['id', 'name', 'sku', 'stock_quantity', 'availability'])
                : [],
            'recentActivity' => $user->can('audit.view')
                ? AuditLog::query()->with('actor:id,name')->latest('created_at')->limit(8)->get()
                    ->map(fn ($l) => ['id' => $l->id, 'action' => $l->action, 'actor' => $l->actor?->name ?? 'System', 'at' => $l->created_at->diffForHumans()])
                : [],
        ]);
    }
}
