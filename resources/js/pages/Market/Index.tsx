import React, { useState, useMemo } from 'react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { formatCurrency } from '@/lib/chargeCalculator';
import {
    ComposedChart,
    Line,
    Bar,
    XAxis,
    YAxis,
    CartesianGrid,
    Tooltip,
    Legend,
    ResponsiveContainer,
    LineChart,
} from 'recharts';
import { ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight, ChevronsUpDown, Search, TrendingUp, TrendingDown, Activity, LayoutGrid } from 'lucide-react';

// ─── Types ───────────────────────────────────────────────────────────────────

interface HistoryRow {
    trading_date: string;
    opening_price: number | null;
    closing_price: number | null;
    high: number | null;
    low: number | null;
    turnover: number | null;
    market_cap: number | null;
    deals: number | null;
    volume: number | null;
    normal_board_volume: number | null;
    block_trade_volume: number | null;
    outstanding_bids: number | null;
    outstanding_offers: number | null;
    price_change: number | null;
    price_change_pct: number | null;
    volume_change: number | null;
    bid_pressure: number | null;
    offer_pressure: number | null;
    abnormal_volume_ratio: number | null;
}

interface Dimension { state: string | null; confidence?: string; detail?: string; }

interface ReadOut { posture?: string | null; timing?: string | null; confidence: string; evidence: string[]; }

interface SeriesPoint { date: string; close: number | null; volume: number | null; ma_short: number | null; ma_long: number | null; accumulation: number | null; }

interface Assessment {
    available: boolean;
    obs_count: number;
    as_of?: string;
    price?: number | null;
    long_term?: ReadOut;
    short_term?: ReadOut;
    trend?: { state: string | null; confidence: string; detail: string; ma_short: number | null; ma_short_obs: number; ma_short_sufficient: boolean; ma_long: number | null; ma_long_obs: number; ma_long_sufficient: boolean };
    momentum?: { state: string | null; change_pct: number | null; sufficient: boolean };
    relative_volume?: { rvol: number | null; baseline: number | null; state: string | null; obs: number; sufficient: boolean };
    volatility?: { daily_volatility_pct: number | null; typical_move_pct: number | null; atr_pct: number | null; obs: number; sufficient: boolean };
    support?: number | null;
    resistance?: number | null;
    sr_sufficient?: boolean;
    risk_reward?: { ratio: number; risk: number; reward: number } | null;
    order_flow?: { imbalance: number | null; state: string | null; confirmed: boolean; detail: string };
    accumulation?: { state: string | null; divergence: boolean; detail: string };
    series?: SeriesPoint[];
}

interface TickerInfo { id: number; symbol: string; company_name: string; sector: string | null; }

interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

interface PaginatedHistory {
    data: HistoryRow[];
    meta: PaginationMeta;
}

interface ChartPoint { date: string; close: number | null; volume: number | null; }

interface SummaryEntry {
    ticker_id: number;
    symbol: string;
    company_name: string;
    close: number | null;
    change_pct: number | null;
    volume: number;
}

interface Summary {
    gainers: SummaryEntry[];
    losers: SummaryEntry[];
    most_active: SummaryEntry[];
    period: string;
    as_of: string | null;
}

interface Props {
    view: 'summary' | 'ticker';
    ticker: TickerInfo | null;
    tab: 'history' | 'analysis';
    history: PaginatedHistory;
    chartSeries: ChartPoint[];
    assessment: Assessment;
    historyPeriod: string;
    summary: Summary | null;
    summaryPeriod: string;
}

// ─── Helpers ─────────────────────────────────────────────────────────────────

const numberOrDash = (value: number | null, fractionDigits = 0): string =>
    value === null || value === undefined ? '-' : value.toLocaleString(undefined, { minimumFractionDigits: fractionDigits, maximumFractionDigits: fractionDigits });

const pct = (value: number | null): string => value === null || value === undefined ? '-' : `${value.toFixed(2)}%`;

const titleCase = (value?: string | null): string => value ? value.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()) : '—';

const num = (value: number | null | undefined, digits = 0): string =>
    value === null || value === undefined ? '—' : value.toLocaleString(undefined, { minimumFractionDigits: digits, maximumFractionDigits: digits });

const toneClass = (state?: string | null): string => {
    switch (state) {
        case 'bullish': case 'favourable': case 'accumulation': case 'above': case 'buyer_heavy': case 'strong':
            return 'text-green-600 dark:text-green-400';
        case 'bearish': case 'unfavourable': case 'distribution': case 'seller_heavy':
            return 'text-red-600 dark:text-red-400';
        case 'exceptional':
            return 'text-amber-600 dark:text-amber-400';
        default:
            return 'text-gray-700 dark:text-gray-300';
    }
};

const confidenceBadge = (confidence?: string) => {
    const map: Record<string, string> = {
        high: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
        medium: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
        low: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
        none: 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400',
    };
    const label = confidence === 'none' ? 'insufficient data' : `${confidence} confidence`;
    return <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${map[confidence ?? 'none']}`}>{label}</span>;
};

// ─── Sub-components ──────────────────────────────────────────────────────────

function ReadOutCard({ title, subtitle, state, readout }: { title: string; subtitle: string; state?: string | null; readout?: ReadOut }) {
    return (
        <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
            <div className="flex items-center justify-between">
                <div>
                    <h3 className="text-sm font-medium text-gray-500 dark:text-gray-400">{title}</h3>
                    <p className="text-xs text-gray-400">{subtitle}</p>
                </div>
                {confidenceBadge(readout?.confidence)}
            </div>
            <p className={`mt-2 text-2xl font-semibold ${toneClass(state)}`}>{titleCase(state)}</p>
            <ul className="mt-3 space-y-1">
                {(readout?.evidence ?? []).map((line, i) => (
                    <li key={i} className="text-xs text-gray-600 dark:text-gray-400">• {line}</li>
                ))}
            </ul>
        </div>
    );
}

function MetricCard({ label, value, hint, tone }: { label: string; value: string; hint?: string; tone?: string | null }) {
    return (
        <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-3">
            <p className="text-xs text-gray-500 dark:text-gray-400">{label}</p>
            <p className={`mt-1 text-lg font-semibold ${toneClass(tone)}`}>{value}</p>
            {hint && <p className="text-xs text-gray-400">{hint}</p>}
        </div>
    );
}

// ─── Period Selector ────────────────────────────────────────────────────────

function PeriodSelector({ periods, active, onChange }: { periods: { value: string; label: string }[]; active: string; onChange: (p: string) => void }) {
    return (
        <div className="flex gap-1">
            {periods.map((p) => (
                <button
                    key={p.value}
                    type="button"
                    onClick={() => onChange(p.value)}
                    className={`rounded-md px-3 py-1.5 text-xs font-medium transition-colors ${
                        active === p.value
                            ? 'bg-blue-600 text-white'
                            : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'
                    }`}
                >
                    {p.label}
                </button>
            ))}
        </div>
    );
}

const SUMMARY_PERIODS = [
    { value: '1d', label: '1D' },
    { value: '1w', label: '1W' },
    { value: '1m', label: '1M' },
    { value: '3m', label: '3M' },
    { value: '6m', label: '6M' },
    { value: '1y', label: '1Y' },
];

const HISTORY_PERIODS = [
    { value: '1w', label: '1W' },
    { value: '1m', label: '1M' },
    { value: '3m', label: '3M' },
    { value: '6m', label: '6M' },
    { value: '1y', label: '1Y' },
    { value: 'all', label: 'All' },
];

// ─── Market Summary ─────────────────────────────────────────────────────────

function LeaderboardCard({
    title,
    icon,
    accentClass,
    entries,
    valueFormatter,
}: {
    title: string;
    icon: React.ReactNode;
    accentClass: string;
    entries: SummaryEntry[];
    valueFormatter: (entry: SummaryEntry) => React.ReactNode;
}) {
    const [expanded, setExpanded] = useState(false);
    const visible = expanded ? entries : entries.slice(0, 5);

    return (
        <div className="rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div className={`flex items-center gap-2 px-4 py-3 ${accentClass}`}>
                {icon}
                <h3 className="text-sm font-semibold">{title}</h3>
            </div>
            {entries.length === 0 ? (
                <p className="px-4 py-6 text-center text-sm text-gray-400">No data for this period</p>
            ) : (
                <div className="divide-y divide-gray-100 dark:divide-gray-700/50">
                    {visible.map((entry, i) => (
                        <button
                            key={entry.ticker_id}
                            type="button"
                            onClick={() => router.get('/market', { ticker: entry.ticker_id, tab: 'analysis' })}
                            className="flex w-full items-center justify-between px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors"
                        >
                            <div className="flex items-center gap-3">
                                <span className="text-xs font-medium text-gray-400 w-4">{i + 1}</span>
                                <div>
                                    <span className="text-sm font-medium text-gray-900 dark:text-white">{entry.symbol}</span>
                                    <p className="text-xs text-gray-500 dark:text-gray-400 truncate max-w-[140px]">{entry.company_name}</p>
                                </div>
                            </div>
                            <div className="text-right">{valueFormatter(entry)}</div>
                        </button>
                    ))}
                </div>
            )}
            {entries.length > 5 && (
                <button
                    type="button"
                    onClick={() => setExpanded(!expanded)}
                    className="w-full border-t border-gray-100 dark:border-gray-700/50 px-4 py-2 text-xs font-medium text-blue-600 dark:text-blue-400 hover:bg-gray-50 dark:hover:bg-gray-700/50"
                >
                    {expanded ? 'Show less' : `Show ${entries.length - 5} more`}
                </button>
            )}
        </div>
    );
}

function MarketSummary({ summary, period }: { summary: Summary; period: string }) {
    const changePeriod = (p: string) => {
        router.get('/market', { period: p }, { preserveScroll: true });
    };

    const changePctNode = (entry: SummaryEntry) => (
        <div className="flex flex-col items-end">
            <span className="text-sm font-medium text-gray-900 dark:text-white">{numberOrDash(entry.close, 2)}</span>
            <span className={`text-xs font-semibold ${entry.change_pct !== null && entry.change_pct > 0 ? 'text-green-600 dark:text-green-400' : entry.change_pct !== null && entry.change_pct < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-500'}`}>
                {entry.change_pct !== null ? `${entry.change_pct > 0 ? '+' : ''}${entry.change_pct.toFixed(2)}%` : '-'}
            </span>
        </div>
    );

    const volumeNode = (entry: SummaryEntry) => (
        <div className="flex flex-col items-end">
            <span className="text-sm font-medium text-gray-900 dark:text-white">{numberOrDash(entry.close, 2)}</span>
            <span className="text-xs text-gray-500 dark:text-gray-400">
                {entry.volume.toLocaleString()} vol
            </span>
        </div>
    );

    return (
        <div className="flex flex-col gap-5">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Market Overview</h2>
                    {summary.as_of && <p className="text-xs text-gray-500 dark:text-gray-400">as of {summary.as_of}</p>}
                </div>
                <PeriodSelector periods={SUMMARY_PERIODS} active={period} onChange={changePeriod} />
            </div>

            <div className="grid gap-4 md:grid-cols-3">
                <LeaderboardCard
                    title="Top Gainers"
                    icon={<TrendingUp className="h-4 w-4 text-green-600 dark:text-green-400" />}
                    accentClass="bg-green-50 dark:bg-green-900/20 text-green-800 dark:text-green-300"
                    entries={summary.gainers}
                    valueFormatter={changePctNode}
                />
                <LeaderboardCard
                    title="Top Losers"
                    icon={<TrendingDown className="h-4 w-4 text-red-600 dark:text-red-400" />}
                    accentClass="bg-red-50 dark:bg-red-900/20 text-red-800 dark:text-red-300"
                    entries={summary.losers}
                    valueFormatter={changePctNode}
                />
                <LeaderboardCard
                    title="Most Active"
                    icon={<Activity className="h-4 w-4 text-blue-600 dark:text-blue-400" />}
                    accentClass="bg-blue-50 dark:bg-blue-900/20 text-blue-800 dark:text-blue-300"
                    entries={summary.most_active}
                    valueFormatter={volumeNode}
                />
            </div>
        </div>
    );
}

// ─── Ticker Combobox ─────────────────────────────────────────────────────────

function TickerSelector({ currentTicker, tab }: { currentTicker: TickerInfo | null; tab: string }) {
    const { tickers } = usePage<SharedData>().props;
    const [open, setOpen] = useState(false);
    const [search, setSearch] = useState('');

    const filtered = useMemo(
        () => search.trim() === ''
            ? tickers
            : tickers.filter(
                (t) => t.symbol.toLowerCase().includes(search.toLowerCase()) || t.company_name.toLowerCase().includes(search.toLowerCase()),
            ),
        [tickers, search],
    );

    const selectTicker = (id: number) => {
        setOpen(false);
        setSearch('');
        router.get('/market', { ticker: id, tab }, { preserveState: false });
    };

    return (
        <div className="relative">
            <button
                type="button"
                onClick={() => setOpen(!open)}
                className="flex items-center gap-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors min-w-[180px]"
            >
                <span className="flex-1 text-left truncate">
                    {currentTicker ? `${currentTicker.symbol} — ${currentTicker.company_name}` : 'Select a stock...'}
                </span>
                <ChevronsUpDown className="h-4 w-4 shrink-0 text-gray-400" />
            </button>

            {open && (
                <>
                    <div className="fixed inset-0 z-30" onClick={() => { setOpen(false); setSearch(''); }} />
                    <div className="absolute left-0 top-full z-40 mt-1 w-72 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-lg">
                        <div className="flex items-center gap-2 border-b border-gray-200 dark:border-gray-700 px-3 py-2">
                            <Search className="h-4 w-4 text-gray-400" />
                            <input
                                type="text"
                                placeholder="Search tickers..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                className="flex-1 bg-transparent text-sm outline-none placeholder:text-gray-400"
                                autoFocus
                            />
                        </div>
                        <div className="max-h-60 overflow-y-auto py-1">
                            {filtered.length === 0 && (
                                <p className="px-3 py-2 text-xs text-gray-400">No tickers found.</p>
                            )}
                            {filtered.map((t) => (
                                <button
                                    key={t.id}
                                    type="button"
                                    onClick={() => selectTicker(t.id)}
                                    className={`flex w-full flex-col items-start px-3 py-2 text-left text-sm hover:bg-gray-100 dark:hover:bg-gray-700/50 ${
                                        currentTicker?.id === t.id ? 'bg-blue-50 dark:bg-blue-900/20' : ''
                                    }`}
                                >
                                    <span className="font-medium text-gray-900 dark:text-white">{t.symbol}</span>
                                    <span className="text-xs text-gray-500 dark:text-gray-400 truncate max-w-full">{t.company_name}</span>
                                </button>
                            ))}
                        </div>
                    </div>
                </>
            )}
        </div>
    );
}

// ─── Tab panels ──────────────────────────────────────────────────────────────

function Pagination({ meta, tickerId, period }: { meta: PaginationMeta; tickerId: number; period: string }) {
    if (meta.last_page <= 1) return null;

    const goTo = (page: number) => {
        router.get('/market', { ticker: tickerId, tab: 'history', period, page }, { preserveScroll: true });
    };

    const btnBase = 'inline-flex items-center justify-center rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-2.5 py-1.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 disabled:opacity-40 disabled:pointer-events-none transition-colors';

    return (
        <div className="flex items-center justify-between">
            <p className="text-xs text-gray-500 dark:text-gray-400">
                Page {meta.current_page} of {meta.last_page} · {meta.total} records
            </p>
            <div className="flex items-center gap-1">
                <button type="button" className={btnBase} disabled={meta.current_page <= 1} onClick={() => goTo(1)}>
                    <ChevronsLeft className="h-4 w-4" />
                </button>
                <button type="button" className={btnBase} disabled={meta.current_page <= 1} onClick={() => goTo(meta.current_page - 1)}>
                    <ChevronLeft className="h-4 w-4" />
                </button>
                <span className="px-2 text-sm font-medium text-gray-700 dark:text-gray-300">{meta.current_page}</span>
                <button type="button" className={btnBase} disabled={meta.current_page >= meta.last_page} onClick={() => goTo(meta.current_page + 1)}>
                    <ChevronRight className="h-4 w-4" />
                </button>
                <button type="button" className={btnBase} disabled={meta.current_page >= meta.last_page} onClick={() => goTo(meta.last_page)}>
                    <ChevronsRight className="h-4 w-4" />
                </button>
            </div>
        </div>
    );
}

function HistoryTab({ ticker, history, chartSeries, period }: { ticker: TickerInfo; history: PaginatedHistory; chartSeries: ChartPoint[]; period: string }) {
    const rows = history.data;
    const meta = history.meta;

    const changePeriod = (p: string) => {
        router.get('/market', { ticker: ticker.id, tab: 'history', period: p }, { preserveScroll: true });
    };

    return (
        <>
            <PeriodSelector periods={HISTORY_PERIODS} active={period} onChange={changePeriod} />

            {/* Chart — full range, not paginated */}
            {chartSeries.length > 0 && (
                <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                    <div className="h-80">
                        <ResponsiveContainer width="100%" height="100%">
                            <ComposedChart data={chartSeries}>
                                <CartesianGrid strokeDasharray="3 3" className="stroke-gray-200 dark:stroke-gray-700" />
                                <XAxis dataKey="date" tick={{ fontSize: 11 }} minTickGap={24} />
                                <YAxis yAxisId="price" tick={{ fontSize: 11 }} domain={['auto', 'auto']} />
                                <YAxis yAxisId="volume" orientation="right" tick={{ fontSize: 11 }} />
                                <Tooltip formatter={(value: any, name: string) => name === 'Close' ? formatCurrency(Number(value)) : Number(value).toLocaleString()} />
                                <Legend />
                                <Bar yAxisId="volume" dataKey="volume" name="Volume" fill="#93c5fd" barSize={6} />
                                <Line yAxisId="price" type="monotone" dataKey="close" name="Close" stroke="#2563eb" dot={false} strokeWidth={2} connectNulls />
                            </ComposedChart>
                        </ResponsiveContainer>
                    </div>
                </div>
            )}

            {rows.length === 0 ? (
                <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-8 text-center text-gray-600 dark:text-gray-400">
                    No historical price data available for this period.
                </div>
            ) : (
                <>
                    <Pagination meta={meta} tickerId={ticker.id} period={period} />

                    <div className="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                        <table className="w-full text-sm">
                            <thead className="bg-gray-50 dark:bg-gray-800/50">
                                <tr className="border-b border-gray-200 dark:border-gray-700">
                                    <th className="px-4 py-2.5 text-left text-xs font-medium text-gray-600 dark:text-gray-400">Date</th>
                                    <th className="px-4 py-2.5 text-right text-xs font-medium text-gray-600 dark:text-gray-400">Close</th>
                                    <th className="px-4 py-2.5 text-center text-xs font-medium text-gray-600 dark:text-gray-400">O / H / L</th>
                                    <th className="px-4 py-2.5 text-right text-xs font-medium text-gray-600 dark:text-gray-400">Volume</th>
                                    <th className="px-4 py-2.5 text-xs font-medium text-gray-600 dark:text-gray-400" style={{ minWidth: 260 }}>Order book (bid vs offer)</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                {rows.map((row) => {
                                    const bids = row.outstanding_bids ?? 0;
                                    const offers = row.outstanding_offers ?? 0;
                                    const total = bids + offers;
                                    const bidPct = total > 0 ? (bids / total) * 100 : 50;
                                    const offerPct = total > 0 ? (offers / total) * 100 : 50;

                                    return (
                                        <tr key={row.trading_date} className="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                            <td className="px-4 py-2.5 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                                                {row.trading_date}
                                            </td>
                                            <td className="px-4 py-2.5 whitespace-nowrap text-right">
                                                <div className="flex flex-col items-end">
                                                    <span className="text-sm font-semibold text-gray-900 dark:text-white">
                                                        {numberOrDash(row.closing_price, 2)}
                                                    </span>
                                                    <span className={`text-xs font-medium ${row.price_change === null ? 'text-gray-400' : row.price_change > 0 ? 'text-green-600 dark:text-green-400' : row.price_change < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-500'}`}>
                                                        {row.price_change_pct !== null ? `${row.price_change_pct > 0 ? '+' : ''}${row.price_change_pct.toFixed(2)}%` : '-'}
                                                    </span>
                                                </div>
                                            </td>
                                            <td className="px-4 py-2.5 whitespace-nowrap text-center text-sm text-gray-600 dark:text-gray-300">
                                                {numberOrDash(row.opening_price, 2)} / {numberOrDash(row.high, 2)} / {numberOrDash(row.low, 2)}
                                            </td>
                                            <td className="px-4 py-2.5 whitespace-nowrap text-right">
                                                <div className="flex flex-col items-end">
                                                    <span className="text-sm font-medium text-gray-900 dark:text-white">
                                                        {numberOrDash(row.volume)}
                                                        {row.block_trade_volume ? (
                                                            <span className="text-xs font-normal text-gray-500 dark:text-gray-400">
                                                                {' '}({numberOrDash(row.block_trade_volume)} blk)
                                                            </span>
                                                        ) : null}
                                                    </span>
                                                    <span className="text-xs text-gray-500 dark:text-gray-400">
                                                        {numberOrDash(row.deals)} deals
                                                    </span>
                                                </div>
                                            </td>
                                            <td className="px-4 py-2.5">
                                                {total > 0 ? (
                                                    <div className="flex flex-col gap-1">
                                                        <div className="flex h-4 w-full overflow-hidden rounded-sm">
                                                            <div className="bg-green-500 dark:bg-green-400" style={{ width: `${bidPct}%` }} />
                                                            <div className="bg-red-500 dark:bg-red-400" style={{ width: `${offerPct}%` }} />
                                                        </div>
                                                        <div className="flex justify-between text-xs">
                                                            <span className="text-gray-600 dark:text-gray-400">{numberOrDash(bids)} bid</span>
                                                            <span className="text-gray-600 dark:text-gray-400">{numberOrDash(offers)} offer</span>
                                                        </div>
                                                    </div>
                                                ) : (
                                                    <span className="text-xs text-gray-400">-</span>
                                                )}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>

                    <Pagination meta={meta} tickerId={ticker.id} period={period} />
                </>
            )}
        </>
    );
}

function AnalysisTab({ ticker, assessment }: { ticker: TickerInfo; assessment: Assessment }) {
    const a = assessment;

    if (!a.available) {
        return (
            <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-8 text-center text-gray-600 dark:text-gray-400">
                No historical data available yet for analysis. This tab becomes more useful as daily data accumulates.
            </div>
        );
    }

    return (
        <>
            <p className="rounded-md bg-gray-50 dark:bg-gray-800/50 px-3 py-2 text-xs text-gray-500 dark:text-gray-400">
                This is a decision-support summary of observed conditions, not a prediction or buy/sell recommendation.
                Read-outs become more confident as more daily data is collected.
            </p>

            <div className="grid gap-4 md:grid-cols-2">
                <ReadOutCard title="Long-term posture" subtitle="Weeks to months" state={a.long_term?.posture} readout={a.long_term} />
                <ReadOutCard title="Short-term timing" subtitle="Days" state={a.short_term?.timing} readout={a.short_term} />
            </div>

            <div className="grid gap-3 grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                <MetricCard label="Trend" value={titleCase(a.trend?.state)} tone={a.trend?.state} hint={a.trend?.detail} />
                <MetricCard label="Momentum" value={titleCase(a.momentum?.state)} tone={a.momentum?.state} hint={a.momentum?.change_pct != null ? `${a.momentum.change_pct}% recent` : 'not enough history'} />
                <MetricCard label="Relative volume" value={a.relative_volume?.rvol != null ? `${a.relative_volume.rvol}×` : '—'} tone={a.relative_volume?.state} hint={a.relative_volume?.sufficient ? `${titleCase(a.relative_volume?.state)} vs median` : 'not enough history'} />
                <MetricCard label="Order pressure" value={titleCase(a.order_flow?.state)} tone={a.order_flow?.state} hint={a.order_flow?.state ? (a.order_flow?.confirmed ? 'confirmed by price/volume' : 'unconfirmed') : undefined} />
                <MetricCard label="Typical daily move" value={a.volatility?.typical_move_pct != null ? `±${a.volatility.typical_move_pct}%` : '—'} hint={a.volatility?.daily_volatility_pct != null ? `σ ${a.volatility.daily_volatility_pct}%${a.volatility.atr_pct != null ? ` · ATR ${a.volatility.atr_pct}%` : ''}` : 'not enough history'} />
                <MetricCard label="Support" value={num(a.support, 2)} hint={a.sr_sufficient ? 'nearest below' : 'not enough history'} />
                <MetricCard label="Resistance" value={num(a.resistance, 2)} hint={a.sr_sufficient ? 'nearest above' : 'not enough history'} />
                <MetricCard label="Risk / reward" value={a.risk_reward ? `${a.risk_reward.ratio} : 1` : '—'} hint={a.risk_reward ? `risk ${num(a.risk_reward.risk, 2)} · reward ${num(a.risk_reward.reward, 2)}` : 'needs support & resistance'} />
            </div>

            {a.order_flow?.state && (
                <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                    <h3 className="text-sm font-medium text-gray-700 dark:text-gray-300">Order-book reading</h3>
                    <p className="mt-1 text-sm text-gray-600 dark:text-gray-400">{a.order_flow.detail}</p>
                </div>
            )}

            <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <h3 className="mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                    Price, moving averages &amp; volume
                    <span className="ml-2 text-xs font-normal text-gray-400">MA shown while filling — labels reflect maturity</span>
                </h3>
                <div className="h-80">
                    <ResponsiveContainer width="100%" height="100%">
                        <ComposedChart data={a.series ?? []}>
                            <CartesianGrid strokeDasharray="3 3" className="stroke-gray-200 dark:stroke-gray-700" />
                            <XAxis dataKey="date" tick={{ fontSize: 11 }} minTickGap={24} />
                            <YAxis yAxisId="price" tick={{ fontSize: 11 }} domain={['auto', 'auto']} />
                            <YAxis yAxisId="volume" orientation="right" tick={{ fontSize: 11 }} />
                            <Tooltip />
                            <Legend />
                            <Bar yAxisId="volume" dataKey="volume" name="Normal Vol" fill="#93c5fd" barSize={5} />
                            <Line yAxisId="price" type="monotone" dataKey="close" name="Close" stroke="#2563eb" dot={false} strokeWidth={2} connectNulls />
                            <Line yAxisId="price" type="monotone" dataKey="ma_short" name="MA short" stroke="#f59e0b" dot={false} strokeWidth={1.5} connectNulls />
                            <Line yAxisId="price" type="monotone" dataKey="ma_long" name="MA long" stroke="#8b5cf6" dot={false} strokeWidth={1.5} connectNulls />
                        </ComposedChart>
                    </ResponsiveContainer>
                </div>
            </div>

            <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <div className="flex items-center justify-between">
                    <h3 className="text-sm font-medium text-gray-700 dark:text-gray-300">Accumulation / distribution</h3>
                    <span className={`text-sm font-medium ${toneClass(a.accumulation?.state)}`}>
                        {titleCase(a.accumulation?.state)}
                        {a.accumulation?.divergence ? ' · divergence' : ''}
                    </span>
                </div>
                <p className="mb-2 text-xs text-gray-500 dark:text-gray-400">{a.accumulation?.detail}</p>
                <div className="h-28">
                    <ResponsiveContainer width="100%" height="100%">
                        <LineChart data={a.series ?? []}>
                            <XAxis dataKey="date" hide />
                            <YAxis hide domain={['auto', 'auto']} />
                            <Tooltip />
                            <Line type="monotone" dataKey="accumulation" name="A/D" stroke="#0ea5e9" dot={false} strokeWidth={2} connectNulls />
                        </LineChart>
                    </ResponsiveContainer>
                </div>
            </div>
        </>
    );
}

// ─── Main Page ───────────────────────────────────────────────────────────────

export default function MarketIndex({ view, ticker, tab, history, chartSeries, assessment, historyPeriod, summary, summaryPeriod }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Market', href: '/market' },
    ];

    const switchTab = (newTab: 'history' | 'analysis') => {
        if (newTab === tab) return;
        router.get('/market', { ticker: ticker?.id, tab: newTab }, { preserveState: false });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={ticker ? `${ticker.symbol} — Market` : 'Market'} />

            <div className="flex flex-col gap-6 p-4">
                {/* Header: ticker selector */}
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-center gap-4">
                        {ticker && (
                            <button
                                type="button"
                                onClick={() => router.get('/market')}
                                className="inline-flex items-center gap-1.5 rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors"
                                title="Back to Market Overview"
                            >
                                <LayoutGrid className="h-4 w-4" />
                                <span className="hidden sm:inline">Overview</span>
                            </button>
                        )}
                        <TickerSelector currentTicker={ticker} tab={tab} />
                        {ticker && (
                            <div>
                                <h1 className="text-xl font-semibold text-gray-900 dark:text-white">{ticker.symbol}</h1>
                                <p className="text-sm text-gray-600 dark:text-gray-400">
                                    {ticker.company_name}
                                    {ticker.sector ? ` · ${ticker.sector}` : ''}
                                    {assessment.as_of ? ` · as of ${assessment.as_of}` : ''}
                                </p>
                            </div>
                        )}
                    </div>
                </div>

                {/* Summary landing — no ticker selected */}
                {view === 'summary' && summary && (
                    <MarketSummary summary={summary} period={summaryPeriod} />
                )}

                {/* Per-stock view */}
                {view === 'ticker' && ticker && (
                    <>
                        {/* Tab bar */}
                        <div className="flex gap-4 border-b border-gray-200 dark:border-gray-700 text-sm">
                            <button
                                type="button"
                                onClick={() => switchTab('analysis')}
                                className={`pb-2 ${tab === 'analysis' ? 'border-b-2 border-blue-600 font-medium text-blue-600' : 'text-gray-500 hover:text-gray-800 dark:hover:text-gray-200'}`}
                            >
                                Analysis
                            </button>
                            <button
                                type="button"
                                onClick={() => switchTab('history')}
                                className={`pb-2 ${tab === 'history' ? 'border-b-2 border-blue-600 font-medium text-blue-600' : 'text-gray-500 hover:text-gray-800 dark:hover:text-gray-200'}`}
                            >
                                Price History
                            </button>
                        </div>

                        {/* Tab content */}
                        {tab === 'history' && <HistoryTab ticker={ticker} history={history} chartSeries={chartSeries} period={historyPeriod} />}
                        {tab === 'analysis' && <AnalysisTab ticker={ticker} assessment={assessment} />}
                    </>
                )}

                {/* No tickers at all */}
                {view === 'summary' && !summary && (
                    <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-8 text-center text-gray-600 dark:text-gray-400">
                        No tickers available. Import market data to get started.
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
