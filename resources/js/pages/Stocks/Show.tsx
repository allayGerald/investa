import React, { useState } from 'react';
import { formatCurrency, formatPercentage } from '@/lib/chargeCalculator';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import WhatIfBuyCalculator from '@/components/WhatIfBuyCalculator';
import { 
    TrendingUp, 
    TrendingDown, 
    DollarSign, 
    PlusCircle, 
    BarChart3, 
    Target,
    ArrowLeft,
    Calculator,
    Percent,
    Banknote,
    Pencil,
    Award,
    ArrowUpDown,
    Activity
} from 'lucide-react';

interface StockPosition {
    total_shares: number;
    average_cost_per_share: {
        raw: number;
        formatted: string;
        display: string;
    };
    average_cost_per_share_with_charges: {
        raw: number;
        formatted: string;
        display: string;
    };
    total_buy_cost: {
        raw: number;
        formatted: string;
        display: string;
    };
    total_buy_cost_with_charges: {
        raw: number;
        formatted: string;
        display: string;
    };
    current_market_value: {
        raw: number;
        formatted: string;
        display: string;
    };
    cost_basis_remaining: {
        raw: number;
        formatted: string;
        display: string;
    };
    net_cash_outflow: {
        raw: number;
        formatted: string;
        display: string;
    };
}

interface StockPerformance {
    unrealized_profit_loss: {
        raw: number;
        formatted: string;
        display: string;
    };
    unrealized_profit_loss_percentage: {
        raw: number;
        formatted: string;
        display: string;
    };
    price_vs_average_cost: {
        raw: number;
        formatted: string;
        display: string;
    };
    price_vs_average_cost_with_charges: {
        raw: number;
        formatted: string;
        display: string;
    };
    is_profitable: boolean;
}

interface RealizedTrading {
    total_shares_sold: number;
    total_sell_proceeds: {
        raw: number;
        formatted: string;
        display: string;
    };
    cost_basis_sold: {
        raw: number;
        formatted: string;
        display: string;
    };
    realized_profit_loss: {
        raw: number;
        formatted: string;
        display: string;
    };
    realized_profit_loss_percentage: {
        raw: number;
        formatted: string;
        display: string;
    };
}

interface DividendIncome {
    total_dividends_gross: {
        raw: number;
        formatted: string;
        display: string;
    };
    total_dividends_net: {
        raw: number;
        formatted: string;
        display: string;
    };
    payment_count: number;
}

interface TotalReturn {
    amount: {
        raw: number;
        formatted: string;
        display: string;
    };
    percentage: {
        raw: number;
        formatted: string;
        display: string;
    };
    is_profitable: boolean;
}

interface TransactionSummary {
    total_transactions: number;
    buy_transactions: number;
    sell_transactions: number;
    total_charges_paid: {
        raw: number;
        formatted: string;
        display: string;
    };
}

interface TimeMetrics {
    average_days_held: number;
    first_transaction_date: string;
    last_transaction_date: string;
}

interface StockDetail {
    ticker_id: number;
    symbol: string;
    company_name: string;
    sector: string;
    current_price: {
        raw: number;
        formatted: string;
        display: string;
    };
    position: StockPosition;
    performance: StockPerformance;
    realized_trading?: RealizedTrading;
    dividend_income: DividendIncome;
    total_return: TotalReturn;
    transaction_summary: TransactionSummary;
    time_metrics: TimeMetrics;
}

interface Transaction {
    id: number;
    ticker: {
        symbol: string;
        company_name: string;
    };
    transaction_type: 'buy' | 'sell' | 'split';
    transaction_date: string;
    shares: number;
    price_per_share: number;
    total_amount: number;
    total_charges: number;
}

interface DividendMetrics {
    ttm_dividends_per_share: number;
    ttm_total_dividends_gross: number;
    ttm_total_dividends_net: number;
    ttm_payment_count: number;
    current_yield_gross: number;
    current_yield_net: number;
    avg_yield_on_cost_gross: number;
    avg_yield_on_cost_net: number;
    forward_dividend_per_share: number;
    forward_yield_gross: number;
    forward_yield_net: number;
    estimated_frequency: number;
    has_dividend_history: boolean;
}

interface DividendRecord {
    id: number;
    ex_dividend_date: string;
    payment_date: string | null;
    dividend_type: string;
    amount_per_share: number;
    shares_held: number;
    total_amount: number;
    net_amount: number;
    yield_on_cost_gross: number;
    yield_on_cost_net: number;
}

interface StockShowProps {
    stock: StockDetail;
    recentTransactions: Transaction[];
    totalTransactions: number;
    dividendMetrics: DividendMetrics;
    recentDividends: DividendRecord[];
}

export default function StockShow({ stock, recentTransactions, totalTransactions, dividendMetrics, recentDividends }: StockShowProps) {
    const [isWhatIfModalOpen, setIsWhatIfModalOpen] = useState(false);
    
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Stocks', href: '/dashboard' },
        { title: stock.symbol, href: '' }
    ];

    const frequencyLabel = (freq: number) => {
        switch (freq) {
            case 4: return 'Quarterly';
            case 2: return 'Semi-Annual';
            default: return 'Annual';
        }
    };

    const isProfit = stock.total_return.is_profitable;
    const profitColor = isProfit ? 'text-green-600' : 'text-red-600';
    const profitBg = isProfit ? 'bg-green-50 dark:bg-green-900/20' : 'bg-red-50 dark:bg-red-900/20';
    const profitIcon = isProfit ? TrendingUp : TrendingDown;
    
    const unrealizedColor = stock.performance.unrealized_profit_loss.raw >= 0 ? 'text-green-600' : 'text-red-600';

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${stock.symbol} - Stock Details - Investa`} />

            <div className="space-y-6">
                {/* Header Section */}
                <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center space-x-4">
                            <Link 
                                href="/dashboard"
                                className="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                            >
                                <ArrowLeft className="h-5 w-5 text-gray-600 dark:text-gray-400" />
                            </Link>
                            <div>
                                <div className="flex items-center space-x-3">
                                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{stock.symbol}</h1>
                                    <span className="px-3 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300 text-sm font-medium rounded-full">
                                        {stock.sector}
                                    </span>
                                </div>
                                <p className="text-gray-600 dark:text-gray-300 mt-1">{stock.company_name}</p>
                                <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                    Current Price: <span className="font-semibold">{stock.current_price.formatted}</span>
                                </p>
                            </div>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <button
                                onClick={() => setIsWhatIfModalOpen(true)}
                                className="inline-flex items-center px-4 py-2 bg-purple-600 text-white text-sm font-medium rounded-lg hover:bg-purple-700 transition-colors"
                            >
                                <Calculator className="h-4 w-4 mr-2" />
                                What-If
                            </button>
                            <Link
                                href={`/transactions/create?ticker_id=${stock.ticker_id}`}
                                className="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors"
                            >
                                <PlusCircle className="h-4 w-4 mr-2" />
                                Transaction
                            </Link>
                            <Link
                                href={`/dividends/create?ticker_id=${stock.ticker_id}`}
                                className="inline-flex items-center px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 transition-colors"
                            >
                                <Banknote className="h-4 w-4 mr-2" />
                                Dividend
                            </Link>
                            <Link
                                href={`/stocks/${stock.ticker_id}/history`}
                                className="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                            >
                                <BarChart3 className="h-4 w-4 mr-2" />
                                Price History
                            </Link>
                            <Link
                                href={`/stocks/${stock.ticker_id}/analysis`}
                                className="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                            >
                                <Activity className="h-4 w-4 mr-2" />
                                Analysis
                            </Link>
                        </div>
                    </div>
                </div>

                {/* Key Metrics Grid */}
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    {/* Total Shares */}
                    <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Total Shares</p>
                                <p className="text-2xl font-bold text-gray-900 dark:text-white mt-2">
                                    {stock.position.total_shares.toLocaleString()}
                                </p>
                            </div>
                            <div className="p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                                <Target className="h-6 w-6 text-blue-600" />
                            </div>
                        </div>
                    </div>

                    {/* Current Value */}
                    <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Current Value</p>
                                <p className="text-2xl font-bold text-gray-900 dark:text-white mt-2">
                                    {stock.position.current_market_value.display}
                                </p>
                            </div>
                            <div className="p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                                <DollarSign className="h-6 w-6 text-green-600" />
                            </div>
                        </div>
                    </div>

                    {/* Total Return */}
                    <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Total Return</p>
                                <p className={`text-2xl font-bold mt-2 ${profitColor}`}>
                                    {stock.total_return.amount.display}
                                </p>
                                <p className={`text-sm mt-1 ${profitColor}`}>
                                    {stock.total_return.percentage.formatted}
                                </p>
                            </div>
                            <div className={`p-3 rounded-lg ${profitBg}`}>
                                {React.createElement(profitIcon, { className: `h-6 w-6 ${profitColor}` })}
                            </div>
                        </div>
                    </div>

                    {/* Average Cost */}
                    <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Avg Cost/Share</p>
                                <p className="text-2xl font-bold text-gray-900 dark:text-white mt-2">
                                    {stock.position.average_cost_per_share_with_charges.display}
                                </p>
                                <p className="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                    Gross: {stock.position.average_cost_per_share.display}
                                </p>
                                <p className={`text-sm mt-1 ${stock.performance.price_vs_average_cost_with_charges.raw >= 0 ? 'text-green-600' : 'text-red-600'}`}>
                                    {stock.performance.price_vs_average_cost_with_charges.raw >= 0 ? '+' : ''}{stock.performance.price_vs_average_cost_with_charges.display} vs current
                                </p>
                            </div>
                            <div className="p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                                <BarChart3 className="h-6 w-6 text-purple-600" />
                            </div>
                        </div>
                    </div>
                </div>

                {/* What-If Buy Calculator Modal */}
                <WhatIfBuyCalculator
                    currentPosition={stock.position}
                    currentPerformance={stock.performance}
                    currentPrice={stock.current_price.raw}
                    symbol={stock.symbol}
                    isOpen={isWhatIfModalOpen}
                    onClose={() => setIsWhatIfModalOpen(false)}
                />

                {/* Total Return Breakdown Banner */}
                <div className={`rounded-lg shadow-sm border p-6 ${isProfit ? 'bg-green-50 dark:bg-green-900/10 border-green-200 dark:border-green-800' : 'bg-red-50 dark:bg-red-900/10 border-red-200 dark:border-red-800'}`}>
                    <div className="flex items-center justify-between mb-3">
                        <div className="flex items-center gap-2">
                            <Award className={`h-5 w-5 ${profitColor}`} />
                            <h3 className={`text-lg font-semibold ${profitColor}`}>Total Return</h3>
                        </div>
                        <div className="text-right">
                            <span className={`text-2xl font-bold ${profitColor}`}>{stock.total_return.amount.formatted}</span>
                            <span className={`ml-2 text-sm font-medium ${profitColor}`}>({stock.total_return.percentage.formatted})</span>
                        </div>
                    </div>
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4">
                        <div className="flex justify-between sm:flex-col sm:items-center">
                            <span className="text-sm text-gray-600 dark:text-gray-400">Unrealized P&L</span>
                            <span className={`font-semibold ${unrealizedColor}`}>{stock.performance.unrealized_profit_loss.formatted}</span>
                        </div>
                        <div className="flex justify-between sm:flex-col sm:items-center">
                            <span className="text-sm text-gray-600 dark:text-gray-400">Realized P&L</span>
                            <span className={`font-semibold ${stock.realized_trading ? (stock.realized_trading.realized_profit_loss.raw >= 0 ? 'text-green-600' : 'text-red-600') : 'text-gray-500'}`}>
                                {stock.realized_trading ? stock.realized_trading.realized_profit_loss.formatted : 'TZS 0.00'}
                            </span>
                        </div>
                        <div className="flex justify-between sm:flex-col sm:items-center">
                            <span className="text-sm text-gray-600 dark:text-gray-400">Dividend Income</span>
                            <span className="font-semibold text-green-600">{stock.dividend_income.total_dividends_net.formatted}</span>
                        </div>
                    </div>
                </div>

                {/* Detailed Information */}
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {/* Investment Summary */}
                    <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">Investment Summary</h3>
                        <div className="space-y-4">
                            {/* Capital Deployed */}
                            <div className="space-y-2">
                                <p className="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Capital Deployed</p>
                                <div className="flex justify-between">
                                    <span className="text-gray-600 dark:text-gray-400">Total Invested (incl. charges)</span>
                                    <span className="font-semibold text-gray-900 dark:text-white">{stock.position.total_buy_cost_with_charges.formatted}</span>
                                </div>
                                {stock.realized_trading && (
                                    <div className="flex justify-between">
                                        <span className="text-gray-600 dark:text-gray-400">Total Sell Proceeds</span>
                                        <span className="font-semibold text-green-600">-{stock.realized_trading.total_sell_proceeds.formatted}</span>
                                    </div>
                                )}
                                <div className="flex justify-between">
                                    <span className="text-gray-600 dark:text-gray-400">Net Cash Outflow</span>
                                    <span className={`font-semibold ${stock.position.net_cash_outflow.raw < 0 ? 'text-green-600' : 'text-gray-900 dark:text-white'}`}>{stock.position.net_cash_outflow.formatted}</span>
                                </div>
                            </div>

                            <hr className="border-gray-200 dark:border-gray-700" />

                            {/* Current Position */}
                            <div className="space-y-2">
                                <p className="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Current Position ({stock.position.total_shares} shares)</p>
                                <div className="flex justify-between">
                                    <span className="text-gray-600 dark:text-gray-400">Cost Basis (FIFO)</span>
                                    <span className="font-semibold text-gray-900 dark:text-white">{stock.position.cost_basis_remaining.formatted}</span>
                                </div>
                                <div className="flex justify-between">
                                    <span className="text-gray-600 dark:text-gray-400">Market Value</span>
                                    <span className="font-semibold text-gray-900 dark:text-white">{stock.position.current_market_value.formatted}</span>
                                </div>
                                <div className={`flex justify-between ${unrealizedColor}`}>
                                    <span className="font-medium">Unrealized P&L</span>
                                    <span className="font-bold">{stock.performance.unrealized_profit_loss.formatted} ({stock.performance.unrealized_profit_loss_percentage.formatted})</span>
                                </div>
                            </div>

                            {/* Realized Trading */}
                            {stock.realized_trading && (
                                <>
                                    <hr className="border-gray-200 dark:border-gray-700" />
                                    <div className="space-y-2">
                                        <p className="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Realized Trading ({stock.realized_trading.total_shares_sold} shares sold)</p>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600 dark:text-gray-400">Cost Basis of Sold (FIFO)</span>
                                            <span className="font-semibold text-gray-900 dark:text-white">{stock.realized_trading.cost_basis_sold.formatted}</span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600 dark:text-gray-400">Sell Proceeds (net)</span>
                                            <span className="font-semibold text-gray-900 dark:text-white">{stock.realized_trading.total_sell_proceeds.formatted}</span>
                                        </div>
                                        <div className={`flex justify-between ${stock.realized_trading.realized_profit_loss.raw >= 0 ? 'text-green-600' : 'text-red-600'}`}>
                                            <span className="font-medium">Realized P&L</span>
                                            <span className="font-bold">{stock.realized_trading.realized_profit_loss.formatted} ({stock.realized_trading.realized_profit_loss_percentage.formatted})</span>
                                        </div>
                                    </div>
                                </>
                            )}

                            {/* Dividend Income */}
                            {stock.dividend_income.payment_count > 0 && (
                                <>
                                    <hr className="border-gray-200 dark:border-gray-700" />
                                    <div className="space-y-2">
                                        <p className="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Dividend Income ({stock.dividend_income.payment_count} payments)</p>
                                        <div className="flex justify-between">
                                            <span className="text-gray-600 dark:text-gray-400">Total Received (gross)</span>
                                            <span className="font-semibold text-gray-900 dark:text-white">{stock.dividend_income.total_dividends_gross.formatted}</span>
                                        </div>
                                        <div className="flex justify-between text-green-600">
                                            <span className="font-medium">Net After Tax</span>
                                            <span className="font-bold">{stock.dividend_income.total_dividends_net.formatted}</span>
                                        </div>
                                    </div>
                                </>
                            )}
                        </div>
                    </div>

                    {/* Transaction & Time Stats */}
                    <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">Trading Statistics</h3>
                        <div className="space-y-4">
                            <div className="flex justify-between">
                                <span className="text-gray-600 dark:text-gray-400">Total Transactions</span>
                                <span className="font-semibold text-gray-900 dark:text-white">{stock.transaction_summary.total_transactions}</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-gray-600 dark:text-gray-400">Buy Transactions</span>
                                <span className="font-semibold text-green-600">{stock.transaction_summary.buy_transactions}</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-gray-600 dark:text-gray-400">Sell Transactions</span>
                                <span className="font-semibold text-red-600">{stock.transaction_summary.sell_transactions}</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-gray-600 dark:text-gray-400">Total Charges Paid</span>
                                <span className="font-semibold text-gray-900 dark:text-white">{stock.transaction_summary.total_charges_paid.formatted}</span>
                            </div>
                            <hr className="border-gray-200 dark:border-gray-700" />
                            <div className="flex justify-between">
                                <span className="text-gray-600 dark:text-gray-400">Avg Days Held</span>
                                <span className="font-semibold text-gray-900 dark:text-white">{stock.time_metrics.average_days_held} days</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-gray-600 dark:text-gray-400">First Purchase</span>
                                <span className="font-semibold text-gray-900 dark:text-white">{new Date(stock.time_metrics.first_transaction_date).toLocaleDateString()}</span>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Dividend Information */}
                {dividendMetrics.has_dividend_history ? (
                    <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700">
                        <div className="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                            <div className="flex items-center justify-between">
                                <div className="flex items-center gap-2">
                                    <Banknote className="h-5 w-5 text-green-600" />
                                    <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Dividend Information</h3>
                                </div>
                                <Link
                                    href={`/dividends?ticker_id=${stock.ticker_id}`}
                                    className="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 text-sm font-medium"
                                >
                                    View All Dividends
                                </Link>
                            </div>
                        </div>
                        
                        <div className="p-6">
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                                <div className="bg-green-50 dark:bg-green-900/20 rounded-lg p-4">
                                    <div className="flex items-center gap-2 mb-2">
                                        <Percent className="h-4 w-4 text-green-600" />
                                        <span className="text-sm font-medium text-gray-600 dark:text-gray-400">Yield on Cost</span>
                                    </div>
                                    <p className="text-2xl font-bold text-green-600">{formatPercentage(dividendMetrics.avg_yield_on_cost_gross)}</p>
                                    <p className="text-sm text-gray-500 dark:text-gray-400">Net: {formatPercentage(dividendMetrics.avg_yield_on_cost_net)}</p>
                                </div>
                                
                                <div className="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4">
                                    <div className="flex items-center gap-2 mb-2">
                                        <TrendingUp className="h-4 w-4 text-blue-600" />
                                        <span className="text-sm font-medium text-gray-600 dark:text-gray-400">Current Yield</span>
                                    </div>
                                    <p className="text-2xl font-bold text-blue-600">{formatPercentage(dividendMetrics.current_yield_gross)}</p>
                                    <p className="text-sm text-gray-500 dark:text-gray-400">Net: {formatPercentage(dividendMetrics.current_yield_net)}</p>
                                </div>
                                
                                <div className="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-4">
                                    <div className="flex items-center gap-2 mb-2">
                                        <DollarSign className="h-4 w-4 text-purple-600" />
                                        <span className="text-sm font-medium text-gray-600 dark:text-gray-400">TTM Dividends</span>
                                    </div>
                                    <p className="text-2xl font-bold text-purple-600">{formatCurrency(dividendMetrics.ttm_dividends_per_share)}/share</p>
                                    <p className="text-sm text-gray-500 dark:text-gray-400">{dividendMetrics.ttm_payment_count} payments ({frequencyLabel(dividendMetrics.estimated_frequency)})</p>
                                </div>
                            </div>
                            
                            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                <div>
                                    <h4 className="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Dividend Summary</h4>
                                    <div className="space-y-2">
                                        <div className="flex justify-between text-sm">
                                            <span className="text-gray-600 dark:text-gray-400">TTM Total (Gross)</span>
                                            <span className="font-medium text-gray-900 dark:text-white">{formatCurrency(dividendMetrics.ttm_total_dividends_gross)}</span>
                                        </div>
                                        <div className="flex justify-between text-sm">
                                            <span className="text-gray-600 dark:text-gray-400">TTM Total (Net)</span>
                                            <span className="font-medium text-gray-900 dark:text-white">{formatCurrency(dividendMetrics.ttm_total_dividends_net)}</span>
                                        </div>
                                        <div className="flex justify-between text-sm">
                                            <span className="text-gray-600 dark:text-gray-400">Forward Dividend/Share</span>
                                            <span className="font-medium text-gray-900 dark:text-white">{formatCurrency(dividendMetrics.forward_dividend_per_share)}</span>
                                        </div>
                                        <div className="flex justify-between text-sm">
                                            <span className="text-gray-600 dark:text-gray-400">Forward Yield (Gross/Net)</span>
                                            <span className="font-medium text-gray-900 dark:text-white">
                                                {formatPercentage(dividendMetrics.forward_yield_gross)} / {formatPercentage(dividendMetrics.forward_yield_net)}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                {recentDividends.length > 0 && (
                                    <div>
                                        <h4 className="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Recent Dividends</h4>
                                        <div className="space-y-2">
                                            {recentDividends.slice(0, 3).map((dividend) => (
                                                <div key={dividend.id} className="flex justify-between items-center text-sm bg-gray-50 dark:bg-gray-700/50 rounded-lg px-3 py-2">
                                                    <div>
                                                        <span className="text-gray-900 dark:text-white font-medium">
                                                            {formatCurrency(dividend.amount_per_share)}/share
                                                        </span>
                                                        <span className="text-gray-500 dark:text-gray-400 ml-2">
                                                            ({new Date(dividend.ex_dividend_date).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })})
                                                        </span>
                                                    </div>
                                                    <div className="text-right">
                                                        <span className="text-green-600 font-medium">{formatPercentage(dividend.yield_on_cost_gross)}</span>
                                                        <span className="text-gray-400 mx-1">/</span>
                                                        <span className="text-blue-600">{formatPercentage(dividend.yield_on_cost_net)}</span>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )}
                            </div>
                        </div>
                    </div>
                ) : (
                    <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center gap-3 text-gray-500 dark:text-gray-400">
                            <Banknote className="h-5 w-5" />
                            <span>No dividend history for this stock.</span>
                            <Link
                                href={`/dividends/create?ticker_id=${stock.ticker_id}`}
                                className="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 text-sm font-medium"
                            >
                                Add Dividend
                            </Link>
                        </div>
                    </div>
                )}

                {/* Recent Transactions */}
                <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700">
                    <div className="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                        <div className="flex items-center justify-between">
                            <h3 className="text-lg font-semibold text-gray-900 dark:text-white">
                                Recent Transactions
                                <span className="ml-2 text-sm font-normal text-gray-500 dark:text-gray-400">
                                    ({totalTransactions} total)
                                </span>
                            </h3>
                            <Link
                                href={`/stocks/${stock.ticker_id}/transactions`}
                                className="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 text-sm font-medium"
                            >
                                View All Transactions →
                            </Link>
                        </div>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead className="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Date
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Type
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Shares
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Price/Share
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Total Amount
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Charges
                                    </th>
                                    <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                {recentTransactions.map((transaction) => (
                                    <tr key={transaction.id} className="hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                            {new Date(transaction.transaction_date).toLocaleDateString()}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <span className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                                                transaction.transaction_type === 'buy' 
                                                    ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' 
                                                    : transaction.transaction_type === 'split'
                                                    ? 'bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300'
                                                    : 'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300'
                                            }`}>
                                                {transaction.transaction_type.toUpperCase()}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                            {transaction.shares.toLocaleString()}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                            {formatCurrency(transaction.price_per_share)}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                            {formatCurrency(transaction.total_amount)}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                            {formatCurrency(transaction.total_charges)}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-right">
                                            <Link
                                                href={`/transactions/${transaction.id}/edit`}
                                                className="inline-flex items-center gap-1 text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 text-sm"
                                            >
                                                <Pencil className="h-4 w-4" />
                                                Edit
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
