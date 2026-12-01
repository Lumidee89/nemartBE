import { AdminPage, Panel } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Btn } from '@/components/admin/ui';
import { formatMoney } from '@/lib/format';
import { router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useMemo, useState } from 'react';

type Count = { status: string; count: number };
type Ranked = { name: string; units: number; revenue: string };

interface Props {
    range: { from: string; to: string };
    sales: { orders: number; revenue: string; refunded: string; discounts: string; average_order: string; daily: { date: string; orders: number; revenue: string }[]; by_category: Ranked[]; top_products: Ranked[] };
    orders: { by_status: Count[]; payment: Count[] };
    inventory: { stock_value: string; low_stock: number; by_availability: Count[] };
    procurement: { open: number; received: number; avg_lead_days: number; spend: string };
    fulfillment: Count[];
    rfq: { submitted: number; quoted: number; accepted: number; open: number };
}

const PRESETS = [
    ['7d', 6],
    ['30d', 29],
    ['90d', 89],
    ['12m', 364],
] as const;

export default function Reports(p: Props) {
    const [from, setFrom] = useState(p.range.from);
    const [to, setTo] = useState(p.range.to);
    const apply = (f: string, t: string) => router.get(route('admin.reports.index'), { from: f, to: t }, { preserveState: true, preserveScroll: true });
    const preset = (days: number) => {
        const end = new Date();
        const start = new Date(end.getTime() - days * 86400000);
        const iso = (d: Date) => d.toISOString().slice(0, 10);
        setFrom(iso(start));
        setTo(iso(end));
        apply(iso(start), iso(end));
    };
    const exportUrl = (r: string) => route('admin.reports.export', { report: r, from: p.range.from, to: p.range.to });

    return (
        <AdminPage title="Reports" breadcrumbs={[{ title: 'Reports', href: '#' }]}>
            {/* Filters: one row, above every chart */}
            <div className="bg-card flex flex-wrap items-end gap-3 rounded-xl border p-3">
                <div className="flex gap-1">
                    {PRESETS.map(([label, days]) => (
                        <button key={label} onClick={() => preset(days)} className="hover:bg-muted rounded-md border px-2.5 py-1.5 text-xs font-medium">
                            {label}
                        </button>
                    ))}
                </div>
                <label className="text-xs">
                    <span className="text-muted-foreground block">From</span>
                    <input type="date" className="input h-8" value={from} onChange={(e) => setFrom(e.target.value)} />
                </label>
                <label className="text-xs">
                    <span className="text-muted-foreground block">To</span>
                    <input type="date" className="input h-8" value={to} onChange={(e) => setTo(e.target.value)} />
                </label>
                <Btn onClick={() => apply(from, to)} className="h-8 py-0">
                    Apply
                </Btn>
                <div className="ml-auto flex flex-wrap gap-2">
                    {['orders', 'inventory', 'procurement'].map((r) => (
                        <a key={r} href={exportUrl(r)} className="hover:bg-muted inline-flex items-center gap-1 rounded-md border px-2.5 py-1.5 text-xs font-medium">
                            <Download className="size-3.5" /> {r} CSV
                        </a>
                    ))}
                </div>
            </div>

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <Stat label="Revenue (paid orders)" value={formatMoney(p.sales.revenue)} />
                <Stat label="Paid orders" value={p.sales.orders} />
                <Stat label="Average order" value={formatMoney(p.sales.average_order)} />
                <Stat label="Refunded" value={formatMoney(p.sales.refunded)} />
                <Stat label="Discounts given" value={formatMoney(p.sales.discounts)} />
            </div>

            <Panel title="Daily revenue">
                <DailyRevenue data={p.sales.daily} />
            </Panel>

            <div className="grid gap-4 lg:grid-cols-2">
                <Panel title="Revenue by category">
                    <RankBars rows={p.sales.by_category} />
                </Panel>
                <Panel title="Top products">
                    <RankBars rows={p.sales.top_products} />
                </Panel>
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <Panel title="Inventory">
                    <p className="text-2xl font-bold tabular-nums">{formatMoney(p.inventory.stock_value)}</p>
                    <p className="text-muted-foreground text-xs">Owned stock at cost · {p.inventory.low_stock} low / out of stock</p>
                    <CountList rows={p.inventory.by_availability} />
                </Panel>
                <Panel title="Procurement">
                    <dl className="grid grid-cols-2 gap-3 text-sm">
                        <Mini label="Open POs" value={p.procurement.open} />
                        <Mini label="Received" value={p.procurement.received} />
                        <Mini label="Avg lead time" value={`${p.procurement.avg_lead_days} d`} />
                        <Mini label="Spend" value={formatMoney(p.procurement.spend)} />
                    </dl>
                    <p className="text-muted-foreground mt-4 mb-1 text-xs font-medium">Fulfillment tasks (all time)</p>
                    <CountList rows={p.fulfillment} />
                </Panel>
                <Panel title="RFQ & quotations">
                    <dl className="grid grid-cols-2 gap-3 text-sm">
                        <Mini label="RFQs submitted" value={p.rfq.submitted} />
                        <Mini label="Quotations sent" value={p.rfq.quoted} />
                        <Mini label="Accepted" value={p.rfq.accepted} />
                        <Mini label="Open RFQs" value={p.rfq.open} />
                    </dl>
                    <p className="text-muted-foreground mt-3 text-xs">Win rate: {p.rfq.quoted ? Math.round((p.rfq.accepted / p.rfq.quoted) * 100) : 0}% of quotations sent in range.</p>
                </Panel>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <Panel title="Orders by status (placed in range)">
                    <CountList rows={p.orders.by_status} />
                </Panel>
                <Panel title="Orders by payment status">
                    <CountList rows={p.orders.payment} />
                </Panel>
            </div>
        </AdminPage>
    );
}

/** Single-series column chart: one hue, 4px rounded tops, 2px gaps, hover tooltip, table fallback. */
function DailyRevenue({ data }: { data: Props['sales']['daily'] }) {
    const [hover, setHover] = useState<number | null>(null);
    const [asTable, setAsTable] = useState(false);
    const max = useMemo(() => Math.max(1, ...data.map((d) => Number(d.revenue))), [data]);
    const total = data.reduce((s, d) => s + Number(d.revenue), 0);

    if (total === 0) return <p className="text-muted-foreground py-10 text-center text-sm">No paid orders in this period.</p>;

    const W = 760;
    const H = 220;
    const pad = { l: 8, r: 8, t: 12, b: 24 };
    const innerW = W - pad.l - pad.r;
    const innerH = H - pad.t - pad.b;
    const step = innerW / data.length;
    const barW = Math.max(2, step - 2); // 2px surface gap between adjacent bars
    const labelEvery = Math.ceil(data.length / 8);

    return (
        <div>
            <div className="mb-2 flex justify-end">
                <button className="text-muted-foreground text-xs underline" onClick={() => setAsTable((v) => !v)}>
                    {asTable ? 'Show chart' : 'Show table'}
                </button>
            </div>
            {asTable ? (
                <div className="max-h-72 overflow-y-auto">
                    <table className="w-full text-sm">
                        <thead className="text-muted-foreground text-left text-xs">
                            <tr>
                                <th className="py-1">Date</th>
                                <th className="py-1 text-right">Orders</th>
                                <th className="py-1 text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {data.map((d) => (
                                <tr key={d.date}>
                                    <td className="py-1">{d.date}</td>
                                    <td className="py-1 text-right tabular-nums">{d.orders}</td>
                                    <td className="py-1 text-right tabular-nums">{formatMoney(d.revenue)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : (
                <div className="relative">
                    <svg viewBox={`0 0 ${W} ${H}`} className="h-56 w-full" role="img" aria-label={`Daily revenue, ${data[0].date} to ${data[data.length - 1].date}`} onMouseLeave={() => setHover(null)}>
                        {[0.25, 0.5, 0.75, 1].map((f) => (
                            <line key={f} x1={pad.l} x2={W - pad.r} y1={pad.t + innerH * (1 - f)} y2={pad.t + innerH * (1 - f)} className="stroke-border" strokeWidth={1} />
                        ))}
                        {data.map((d, i) => {
                            const h = (Number(d.revenue) / max) * innerH;
                            const x = pad.l + i * step + 1;
                            const y = pad.t + innerH - h;
                            const r = Math.min(4, barW / 2, h);
                            return (
                                <g key={d.date}>
                                    {h > 0 && (
                                        <path
                                            d={`M${x},${pad.t + innerH} V${y + r} Q${x},${y} ${x + r},${y} H${x + barW - r} Q${x + barW},${y} ${x + barW},${y + r} V${pad.t + innerH} Z`}
                                            className={hover === null || hover === i ? 'fill-ink dark:fill-brand' : 'fill-ink/35 dark:fill-brand/35'}
                                        />
                                    )}
                                    {/* Hit target taller and wider than the mark */}
                                    <rect x={pad.l + i * step} y={pad.t} width={step} height={innerH} fill="transparent" onMouseEnter={() => setHover(i)} />
                                    {i % labelEvery === 0 && (
                                        <text x={x + barW / 2} y={H - 6} textAnchor="middle" className="fill-muted-foreground text-[10px]">
                                            {d.date.slice(5)}
                                        </text>
                                    )}
                                </g>
                            );
                        })}
                        <line x1={pad.l} x2={W - pad.r} y1={pad.t + innerH} y2={pad.t + innerH} className="stroke-muted-foreground/40" strokeWidth={1} />
                    </svg>
                    {hover !== null && (
                        <div
                            className="bg-popover pointer-events-none absolute top-0 z-10 -translate-x-1/2 rounded-lg border px-3 py-2 text-xs shadow-lg"
                            style={{ left: `${((pad.l + hover * step + step / 2) / W) * 100}%` }}
                        >
                            <p className="font-medium">{data[hover].date}</p>
                            <p className="tabular-nums">{formatMoney(data[hover].revenue)}</p>
                            <p className="text-muted-foreground">{data[hover].orders} order(s)</p>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}

/** Ranked horizontal bars — magnitude in one hue, value labels in text ink. */
function RankBars({ rows }: { rows: Ranked[] }) {
    if (rows.length === 0) return <p className="text-muted-foreground text-sm">No sales in this period.</p>;
    const max = Math.max(1, ...rows.map((r) => Number(r.revenue)));
    return (
        <ul className="space-y-2.5">
            {rows.map((r) => (
                <li key={r.name} className="grid grid-cols-[minmax(0,11rem)_1fr_auto] items-center gap-3 text-sm" title={`${r.name}: ${formatMoney(r.revenue)} · ${r.units} units`}>
                    <span className="truncate">{r.name}</span>
                    <span className="bg-muted h-2 overflow-hidden rounded-full">
                        <span className="bg-ink dark:bg-brand block h-full rounded-full" style={{ width: `${(Number(r.revenue) / max) * 100}%` }} />
                    </span>
                    <span className="text-right tabular-nums">
                        {formatMoney(r.revenue)} <span className="text-muted-foreground text-xs">· {r.units}u</span>
                    </span>
                </li>
            ))}
        </ul>
    );
}

function CountList({ rows }: { rows: Count[] }) {
    return (
        <ul className="mt-2 space-y-1.5 text-sm">
            {rows.filter((r) => r.count > 0).length === 0 && <li className="text-muted-foreground">None.</li>}
            {rows
                .filter((r) => r.count > 0)
                .map((r) => (
                    <li key={r.status} className="flex items-center justify-between">
                        <StatusPill value={r.status} />
                        <span className="tabular-nums">{r.count}</span>
                    </li>
                ))}
        </ul>
    );
}

function Stat({ label, value }: { label: string; value: string | number }) {
    return (
        <div className="bg-card rounded-xl border p-4">
            <p className="text-muted-foreground text-xs">{label}</p>
            <p className="mt-2 text-2xl font-bold tabular-nums">{value}</p>
        </div>
    );
}

function Mini({ label, value }: { label: string; value: string | number }) {
    return (
        <div>
            <dt className="text-muted-foreground text-xs">{label}</dt>
            <dd className="text-lg font-semibold tabular-nums">{value}</dd>
        </div>
    );
}
