import React from 'react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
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
import { ArrowLeft } from 'lucide-react';

interface Dimension {
    state: string | null;
    confidence?: string;
    detail?: string;
}

interface ReadOut {
    posture?: string | null;
    timing?: string | null;
    confidence: string;
    evidence: string[];
}

interface SeriesPoint {
    date: string;
    close: number | null;
    volume: number | null;
    ma_short: number | null;
    ma_long: number | null;
    accumulation: number | null;
}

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

interface TickerInfo {
    id: number;
    symbol: string;
    company_name: string;
    sector: string | null;
}

interface Props {
    ticker: TickerInfo;
    assessment: Assessment;
}

const titleCase = (value?: string | null): string =>
    value ? value.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()) : '—';

const num = (value: number | null | undefined, digits = 0): string =>
    value === null || value === undefined
        ? '—'
        : value.toLocaleString(undefined, { minimumFractionDigits: digits, maximumFractionDigits: digits });

// Neutral, non-prescriptive colour cues. These describe the reading, not advice.
const toneClass = (state?: string | null): string => {
    switch (state) {
        case 'bullish':
        case 'favourable':
        case 'accumulation':
        case 'above':
        case 'buyer_heavy':
        case 'strong':
            return 'text-green-600 dark:text-green-400';
        case 'bearish':
        case 'unfavourable':
        case 'distribution':
        case 'seller_heavy':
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
                    <li key={i} className="text-xs text-gray-600 dark:text-gray-400">
                        • {line}
                    </li>
                ))}
            </ul>
        </div>
    );
}

function Metric({ label, value, hint, tone }: { label: string; value: string; hint?: string; tone?: string | null }) {
    return (
        <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-3">
            <p className="text-xs text-gray-500 dark:text-gray-400">{label}</p>
            <p className={`mt-1 text-lg font-semibold ${toneClass(tone)}`}>{value}</p>
            {hint && <p className="text-xs text-gray-400">{hint}</p>}
        </div>
    );
}

export default function Analysis({ ticker, assessment }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: ticker.symbol, href: `/stocks/${ticker.id}` },
        { title: 'Analysis', href: `/stocks/${ticker.id}/analysis` },
    ];

    const a = assessment;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${ticker.symbol} Analysis`} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold text-gray-900 dark:text-white">
                            {ticker.symbol} <span className="text-gray-500">Analysis</span>
                        </h1>
                        <p className="text-sm text-gray-600 dark:text-gray-400">
                            {ticker.company_name}
                            {ticker.sector ? ` · ${ticker.sector}` : ''}
                            {a.as_of ? ` · as of ${a.as_of} (${a.obs_count} obs)` : ''}
                        </p>
                    </div>
                    <Link href={`/stocks/${ticker.id}`} className="inline-flex items-center gap-2 text-sm text-blue-600 hover:text-blue-700">
                        <ArrowLeft className="h-4 w-4" /> Back to stock
                    </Link>
                </div>

                {/* Tab nav */}
                <div className="flex gap-4 border-b border-gray-200 dark:border-gray-700 text-sm">
                    <Link href={`/stocks/${ticker.id}/history`} className="pb-2 text-gray-500 hover:text-gray-800 dark:hover:text-gray-200">
                        Price History
                    </Link>
                    <span className="border-b-2 border-blue-600 pb-2 font-medium text-blue-600">Analysis</span>
                </div>

                {!a.available ? (
                    <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-8 text-center text-gray-600 dark:text-gray-400">
                        No historical data available yet for analysis. This tab becomes more useful as daily data accumulates.
                    </div>
                ) : (
                    <>
                        <p className="rounded-md bg-gray-50 dark:bg-gray-800/50 px-3 py-2 text-xs text-gray-500 dark:text-gray-400">
                            This is a decision-support summary of observed conditions, not a prediction or buy/sell recommendation.
                            Read-outs become more confident as more daily data is collected.
                        </p>

                        {/* Two separated read-outs */}
                        <div className="grid gap-4 md:grid-cols-2">
                            <ReadOutCard title="Long-term posture" subtitle="Weeks to months" state={a.long_term?.posture} readout={a.long_term} />
                            <ReadOutCard title="Short-term timing" subtitle="Days" state={a.short_term?.timing} readout={a.short_term} />
                        </div>

                        {/* Metric grid */}
                        <div className="grid gap-3 grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                            <Metric label="Trend" value={titleCase(a.trend?.state)} tone={a.trend?.state} hint={a.trend?.detail} />
                            <Metric
                                label="Momentum"
                                value={titleCase(a.momentum?.state)}
                                tone={a.momentum?.state}
                                hint={a.momentum?.change_pct != null ? `${a.momentum.change_pct}% recent` : 'not enough history'}
                            />
                            <Metric
                                label="Relative volume"
                                value={a.relative_volume?.rvol != null ? `${a.relative_volume.rvol}×` : '—'}
                                tone={a.relative_volume?.state}
                                hint={a.relative_volume?.sufficient ? `${titleCase(a.relative_volume?.state)} vs median` : 'not enough history'}
                            />
                            <Metric
                                label="Order pressure"
                                value={titleCase(a.order_flow?.state)}
                                tone={a.order_flow?.state}
                                hint={a.order_flow?.state ? (a.order_flow?.confirmed ? 'confirmed by price/volume' : 'unconfirmed') : undefined}
                            />
                            <Metric
                                label="Typical daily move"
                                value={a.volatility?.typical_move_pct != null ? `±${a.volatility.typical_move_pct}%` : '—'}
                                hint={a.volatility?.daily_volatility_pct != null ? `σ ${a.volatility.daily_volatility_pct}%${a.volatility.atr_pct != null ? ` · ATR ${a.volatility.atr_pct}%` : ''}` : 'not enough history'}
                            />
                            <Metric label="Support" value={num(a.support, 2)} hint={a.sr_sufficient ? 'nearest below' : 'not enough history'} />
                            <Metric label="Resistance" value={num(a.resistance, 2)} hint={a.sr_sufficient ? 'nearest above' : 'not enough history'} />
                            <Metric
                                label="Risk / reward"
                                value={a.risk_reward ? `${a.risk_reward.ratio} : 1` : '—'}
                                hint={a.risk_reward ? `risk ${num(a.risk_reward.risk, 2)} · reward ${num(a.risk_reward.reward, 2)}` : 'needs support & resistance'}
                            />
                        </div>

                        {/* Order-flow interpretation */}
                        {a.order_flow?.state && (
                            <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                                <h3 className="text-sm font-medium text-gray-700 dark:text-gray-300">Order-book reading</h3>
                                <p className="mt-1 text-sm text-gray-600 dark:text-gray-400">{a.order_flow.detail}</p>
                            </div>
                        )}

                        {/* Price + MA overlays */}
                        <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                            <h3 className="mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                                Price, moving averages &amp; volume
                                <span className="ml-2 text-xs font-normal text-gray-400">
                                    MA{a.trend?.ma_short_obs != null ? '' : ''} shown while filling — labels reflect maturity
                                </span>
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

                        {/* Accumulation / distribution */}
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
                )}
            </div>
        </AppLayout>
    );
}
