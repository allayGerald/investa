import React, { useState } from 'react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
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
} from 'recharts';
import { ArrowLeft } from 'lucide-react';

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

interface TickerInfo {
    id: number;
    symbol: string;
    company_name: string;
    sector: string | null;
}

interface Props {
    ticker: TickerInfo;
    history: HistoryRow[];
    range: { from: string; to: string };
}

const numberOrDash = (value: number | null, fractionDigits = 0): string =>
    value === null || value === undefined
        ? '-'
        : value.toLocaleString(undefined, {
              minimumFractionDigits: fractionDigits,
              maximumFractionDigits: fractionDigits,
          });

const pct = (value: number | null): string =>
    value === null || value === undefined ? '-' : `${value.toFixed(2)}%`;

export default function History({ ticker, history, range }: Props) {
    const [from, setFrom] = useState(range.from);
    const [to, setTo] = useState(range.to);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: ticker.symbol, href: `/stocks/${ticker.id}` },
        { title: 'Price History', href: `/stocks/${ticker.id}/history` },
    ];

    const applyRange = (e: React.FormEvent) => {
        e.preventDefault();
        router.get(`/stocks/${ticker.id}/history`, { from, to }, { preserveState: true, preserveScroll: true });
    };

    const chartData = history.map((row) => ({
        date: row.trading_date,
        close: row.closing_price,
        volume: row.volume,
    }));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${ticker.symbol} Price History`} />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold text-gray-900 dark:text-white">
                            {ticker.symbol} <span className="text-gray-500">Price History</span>
                        </h1>
                        <p className="text-sm text-gray-600 dark:text-gray-400">
                            {ticker.company_name}
                            {ticker.sector ? ` · ${ticker.sector}` : ''}
                        </p>
                    </div>
                    <Link
                        href={`/stocks/${ticker.id}`}
                        className="inline-flex items-center gap-2 text-sm text-blue-600 hover:text-blue-700"
                    >
                        <ArrowLeft className="h-4 w-4" /> Back to stock
                    </Link>
                </div>

                {/* Tab nav */}
                <div className="flex gap-4 border-b border-gray-200 dark:border-gray-700 text-sm">
                    <span className="border-b-2 border-blue-600 pb-2 font-medium text-blue-600">Price History</span>
                    <Link
                        href={`/stocks/${ticker.id}/analysis`}
                        className="pb-2 text-gray-500 hover:text-gray-800 dark:hover:text-gray-200"
                    >
                        Analysis
                    </Link>
                </div>

                {/* Date range selector */}
                <form onSubmit={applyRange} className="flex flex-wrap items-end gap-3">
                    <label className="flex flex-col text-sm text-gray-700 dark:text-gray-300">
                        From
                        <input
                            type="date"
                            value={from}
                            onChange={(e) => setFrom(e.target.value)}
                            className="mt-1 rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm"
                        />
                    </label>
                    <label className="flex flex-col text-sm text-gray-700 dark:text-gray-300">
                        To
                        <input
                            type="date"
                            value={to}
                            onChange={(e) => setTo(e.target.value)}
                            className="mt-1 rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm"
                        />
                    </label>
                    <button
                        type="submit"
                        className="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                    >
                        Apply
                    </button>
                </form>

                {history.length === 0 ? (
                    <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-8 text-center text-gray-600 dark:text-gray-400">
                        No historical price data available for this period.
                    </div>
                ) : (
                    <>
                        {/* Chart */}
                        <div className="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                            <div className="h-80">
                                <ResponsiveContainer width="100%" height="100%">
                                    <ComposedChart data={chartData}>
                                        <CartesianGrid strokeDasharray="3 3" className="stroke-gray-200 dark:stroke-gray-700" />
                                        <XAxis dataKey="date" tick={{ fontSize: 11 }} minTickGap={24} />
                                        <YAxis yAxisId="price" tick={{ fontSize: 11 }} domain={['auto', 'auto']} />
                                        <YAxis yAxisId="volume" orientation="right" tick={{ fontSize: 11 }} />
                                        <Tooltip
                                            formatter={(value: any, name: string) =>
                                                name === 'Close' ? formatCurrency(Number(value)) : Number(value).toLocaleString()
                                            }
                                        />
                                        <Legend />
                                        <Bar yAxisId="volume" dataKey="volume" name="Volume" fill="#93c5fd" barSize={6} />
                                        <Line
                                            yAxisId="price"
                                            type="monotone"
                                            dataKey="close"
                                            name="Close"
                                            stroke="#2563eb"
                                            dot={false}
                                            strokeWidth={2}
                                            connectNulls
                                        />
                                    </ComposedChart>
                                </ResponsiveContainer>
                            </div>
                        </div>

                        {/* Table */}
                        <div className="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                            <table className="w-full text-sm">
                                <thead className="bg-gray-50 dark:bg-gray-800/50">
                                    <tr className="border-b border-gray-200 dark:border-gray-700 text-xs font-medium text-gray-600 dark:text-gray-400">
                                        <th className="px-3 py-2 text-left">Date</th>
                                        <th className="px-3 py-2 text-right">Open</th>
                                        <th className="px-3 py-2 text-right">Close</th>
                                        <th className="px-3 py-2 text-right">Change</th>
                                        <th className="px-3 py-2 text-right">High</th>
                                        <th className="px-3 py-2 text-right">Low</th>
                                        <th className="px-3 py-2 text-right">Volume</th>
                                        <th className="px-3 py-2 text-right">Normal Vol</th>
                                        <th className="px-3 py-2 text-right">Block Vol</th>
                                        <th className="px-3 py-2 text-right">Deals</th>
                                        <th className="px-3 py-2 text-right">Turnover</th>
                                        <th className="px-3 py-2 text-right">Bids</th>
                                        <th className="px-3 py-2 text-right">Offers</th>
                                        <th className="px-3 py-2 text-right">Bid Pressure</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {history.map((row) => (
                                        <tr
                                            key={row.trading_date}
                                            className="border-b border-gray-100 dark:border-gray-700 last:border-b-0 hover:bg-gray-50 dark:hover:bg-gray-700/50"
                                        >
                                            <td className="px-3 py-2 text-left font-medium text-gray-900 dark:text-white">
                                                {row.trading_date}
                                            </td>
                                            <td className="px-3 py-2 text-right">{numberOrDash(row.opening_price, 2)}</td>
                                            <td className="px-3 py-2 text-right">{numberOrDash(row.closing_price, 2)}</td>
                                            <td
                                                className={`px-3 py-2 text-right ${
                                                    row.price_change === null
                                                        ? ''
                                                        : row.price_change >= 0
                                                          ? 'text-green-600'
                                                          : 'text-red-600'
                                                }`}
                                            >
                                                {pct(row.price_change_pct)}
                                            </td>
                                            <td className="px-3 py-2 text-right">{numberOrDash(row.high, 2)}</td>
                                            <td className="px-3 py-2 text-right">{numberOrDash(row.low, 2)}</td>
                                            <td className="px-3 py-2 text-right">{numberOrDash(row.volume)}</td>
                                            <td className="px-3 py-2 text-right font-medium text-gray-900 dark:text-white">{numberOrDash(row.normal_board_volume)}</td>
                                            <td className="px-3 py-2 text-right">{numberOrDash(row.block_trade_volume)}</td>
                                            <td className="px-3 py-2 text-right">{numberOrDash(row.deals)}</td>
                                            <td className="px-3 py-2 text-right">{numberOrDash(row.turnover, 2)}</td>
                                            <td className="px-3 py-2 text-right">{numberOrDash(row.outstanding_bids)}</td>
                                            <td className="px-3 py-2 text-right">{numberOrDash(row.outstanding_offers)}</td>
                                            <td className="px-3 py-2 text-right">
                                                {row.bid_pressure === null ? '-' : `${(row.bid_pressure * 100).toFixed(1)}%`}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </>
                )}
            </div>
        </AppLayout>
    );
}
