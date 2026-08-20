import { formatCurrency, formatPercentage } from '@/lib/chargeCalculator';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { PlusCircle, Edit, Trash2, TrendingUp, TrendingDown, Filter, Search, Wallet } from 'lucide-react';
import { useState, useEffect } from 'react';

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
    current_amount: number;
    profit_loss: number;
    profit_loss_percentage: number;
    realized_profit_loss?: number;
    realized_profit_loss_percentage?: number;
    is_realized: boolean;
    funded_amount: number | null;
    broker_balance: number | null;
    has_funding_difference: boolean;
    control_number: string | null;
    bank_reference: string | null;
}

interface PaginationData {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    has_more_pages: boolean;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

interface Filters {
    per_page?: number;
    ticker?: string;
    date_from?: string;
    date_to?: string;
}

interface TickerOption {
    value: string;
    label: string;
}

interface BrokerBalanceSummary {
    total_funded: number;
    total_cost: number;
    total_balance: number;
    transaction_count: number;
    has_balances: boolean;
}

interface TransactionsIndexProps {
    transactions: Transaction[];
    pagination: PaginationData;
    filters: Filters;
    tickers: TickerOption[];
    brokerBalanceSummary: BrokerBalanceSummary;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Transactions',
        href: '/transactions',
    },
];

export default function TransactionsIndex({ transactions, pagination, filters, tickers, brokerBalanceSummary }: TransactionsIndexProps) {
    const [localFilters, setLocalFilters] = useState<Filters>({
        per_page: filters.per_page || 15,
        ticker: filters.ticker || '',
        date_from: filters.date_from || '',
        date_to: filters.date_to || '',
    });
    const [showFilters, setShowFilters] = useState(false);

    const handleDelete = (id: number) => {
        if (confirm('Are you sure you want to delete this transaction?')) {
            router.delete(`/transactions/${id}`);
        }
    };

    const applyFilters = () => {
        const params = new URLSearchParams();
        
        if (localFilters.per_page && localFilters.per_page !== 15) {
            params.append('per_page', localFilters.per_page.toString());
        }
        if (localFilters.ticker) {
            params.append('ticker', localFilters.ticker);
        }
        if (localFilters.date_from) {
            params.append('date_from', localFilters.date_from);
        }
        if (localFilters.date_to) {
            params.append('date_to', localFilters.date_to);
        }

        const queryString = params.toString();
        router.get(`/transactions${queryString ? '?' + queryString : ''}`);
    };

    const clearFilters = () => {
        setLocalFilters({
            per_page: 15,
            ticker: '',
            date_from: '',
            date_to: '',
        });
        router.get('/transactions');
    };

    const updatePageLength = (perPage: number) => {
        const newFilters = { ...localFilters, per_page: perPage };
        setLocalFilters(newFilters);
        
        const params = new URLSearchParams();
        params.append('per_page', perPage.toString());
        if (localFilters.ticker) params.append('ticker', localFilters.ticker);
        if (localFilters.date_from) params.append('date_from', localFilters.date_from);
        if (localFilters.date_to) params.append('date_to', localFilters.date_to);

        router.get(`/transactions?${params.toString()}`);
    };

    const buildUrlWithFilters = (page?: number) => {
        const params = new URLSearchParams();
        
        if (page && page !== 1) {
            params.append('page', page.toString());
        }
        if (filters.per_page && filters.per_page !== 15) {
            params.append('per_page', filters.per_page.toString());
        }
        if (filters.ticker) {
            params.append('ticker', filters.ticker);
        }
        if (filters.date_from) {
            params.append('date_from', filters.date_from);
        }
        if (filters.date_to) {
            params.append('date_to', filters.date_to);
        }

        const queryString = params.toString();
        return `/transactions${queryString ? '?' + queryString : ''}`;
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Transactions - Investa" />
            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-6">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-3xl font-bold text-gray-900 dark:text-white">Transactions</h1>
                        <p className="text-gray-600 dark:text-gray-400 mt-1">Manage your DSE stock transactions</p>
                    </div>
                    <Link
                        href="/transactions/create"
                        className="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors"
                    >
                        <PlusCircle className="h-4 w-4" />
                        Add Transaction
                    </Link>
                </div>

                {/* Broker Balance Summary Card */}
                {brokerBalanceSummary.has_balances && (
                    <div className={`rounded-lg border p-4 ${
                        brokerBalanceSummary.total_balance >= 0 
                            ? 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800' 
                            : 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800'
                    }`}>
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-3">
                                <div className={`p-2 rounded-full ${
                                    brokerBalanceSummary.total_balance >= 0 
                                        ? 'bg-green-100 dark:bg-green-800' 
                                        : 'bg-red-100 dark:bg-red-800'
                                }`}>
                                    <Wallet className={`h-5 w-5 ${
                                        brokerBalanceSummary.total_balance >= 0 
                                            ? 'text-green-600 dark:text-green-300' 
                                            : 'text-red-600 dark:text-red-300'
                                    }`} />
                                </div>
                                <div>
                                    <p className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Broker Balance Summary
                                    </p>
                                    <p className="text-xs text-gray-500 dark:text-gray-400">
                                        {brokerBalanceSummary.transaction_count} transaction{brokerBalanceSummary.transaction_count !== 1 ? 's' : ''} with funding differences
                                    </p>
                                </div>
                            </div>
                            <div className="text-right">
                                <p className={`text-lg font-bold ${
                                    brokerBalanceSummary.total_balance >= 0 
                                        ? 'text-green-600 dark:text-green-400' 
                                        : 'text-red-600 dark:text-red-400'
                                }`}>
                                    {formatCurrency(Math.abs(brokerBalanceSummary.total_balance))}
                                </p>
                                <p className={`text-xs ${
                                    brokerBalanceSummary.total_balance >= 0 
                                        ? 'text-green-600 dark:text-green-400' 
                                        : 'text-red-600 dark:text-red-400'
                                }`}>
                                    {brokerBalanceSummary.total_balance >= 0 ? 'Credit at Broker' : 'Owed to Broker'}
                                </p>
                            </div>
                        </div>
                    </div>
                )}

                {/* Filters and Controls */}
                <div className="space-y-4">
                    {/* Filter Toggle and Page Length Controls */}
                    <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div className="flex items-center gap-4">
                            <button
                                onClick={() => setShowFilters(!showFilters)}
                                className="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                            >
                                <Filter className="h-4 w-4" />
                                Filters
                                {(filters.ticker || filters.date_from || filters.date_to) && (
                                    <span className="inline-flex items-center justify-center w-2 h-2 bg-blue-600 rounded-full"></span>
                                )}
                            </button>
                            
                            {/* Results count - mobile */}
                            <div className="text-sm text-gray-600 dark:text-gray-400 sm:hidden">
                                {pagination.total} results
                            </div>
                        </div>

                        {/* Page Length Control */}
                        <div className="flex items-center gap-2">
                            <span className="text-sm text-gray-600 dark:text-gray-400">Show:</span>
                            <select
                                value={localFilters.per_page}
                                onChange={(e) => updatePageLength(Number(e.target.value))}
                                className="text-sm border border-gray-300 dark:border-gray-600 rounded-md px-2 py-1 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            >
                                <option value={5}>5</option>
                                <option value={10}>10</option>
                                <option value={15}>15</option>
                                <option value={25}>25</option>
                                <option value={50}>50</option>
                            </select>
                            <span className="text-sm text-gray-600 dark:text-gray-400">per page</span>
                        </div>
                    </div>

                    {/* Filter Panel */}
                    {showFilters && (
                        <div className="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                {/* Ticker Filter */}
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Ticker
                                    </label>
                                    <select
                                        value={localFilters.ticker}
                                        onChange={(e) => setLocalFilters({ ...localFilters, ticker: e.target.value })}
                                        className="w-full border border-gray-300 dark:border-gray-600 rounded-md px-3 py-2 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    >
                                        <option value="">All Tickers</option>
                                        {tickers.map((ticker) => (
                                            <option key={ticker.value} value={ticker.value}>
                                                {ticker.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                {/* Date From Filter */}
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        From Date
                                    </label>
                                    <input
                                        type="date"
                                        value={localFilters.date_from}
                                        onChange={(e) => setLocalFilters({ ...localFilters, date_from: e.target.value })}
                                        className="w-full border border-gray-300 dark:border-gray-600 rounded-md px-3 py-2 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    />
                                </div>

                                {/* Date To Filter */}
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        To Date
                                    </label>
                                    <input
                                        type="date"
                                        value={localFilters.date_to}
                                        onChange={(e) => setLocalFilters({ ...localFilters, date_to: e.target.value })}
                                        className="w-full border border-gray-300 dark:border-gray-600 rounded-md px-3 py-2 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    />
                                </div>
                            </div>

                            {/* Filter Actions */}
                            <div className="flex flex-col sm:flex-row gap-2 mt-4">
                                <button
                                    onClick={applyFilters}
                                    className="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md transition-colors"
                                >
                                    <Search className="h-4 w-4" />
                                    Apply Filters
                                </button>
                                <button
                                    onClick={clearFilters}
                                    className="inline-flex items-center justify-center gap-2 px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-md transition-colors"
                                >
                                    Clear All
                                </button>
                            </div>
                        </div>
                    )}
                </div>

                {/* Transactions List */}
                <div className="space-y-4">
                    {transactions.length > 0 ? (
                        <>
                            {/* Desktop Table - Hidden on mobile */}
                            <div className="hidden lg:block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                                <table className="w-full">
                                    <thead className="bg-gray-50 dark:bg-gray-700">
                                        <tr>
                                            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                                Date & Ticker
                                            </th>
                                            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                                Type
                                            </th>
                                            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                                Shares & Price
                                            </th>
                                            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                                Investment
                                            </th>
                                            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                                Performance
                                            </th>
                                            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                                Broker Balance
                                            </th>
                                            <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                                Actions
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                        {transactions.map((transaction) => (
                                            <tr key={transaction.id} className="hover:bg-gray-50 dark:hover:bg-gray-700">
                                                <td className="px-4 py-4">
                                                    <div>
                                                        <div className="text-sm font-medium text-gray-900 dark:text-white">
                                                            {transaction.ticker.symbol}
                                                        </div>
                                                        <div className="text-xs text-gray-500 dark:text-gray-400">
                                                            {new Date(transaction.transaction_date).toLocaleDateString()}
                                                        </div>
                                                    </div>
                                                </td>
                                                <td className="px-4 py-4">
                                                    <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                                                        transaction.transaction_type === 'buy' 
                                                            ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' 
                                                            : transaction.transaction_type === 'split'
                                                            ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200'
                                                            : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'
                                                    }`}>
                                                        {transaction.transaction_type.toUpperCase()}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-4">
                                                    <div>
                                                        <div className="text-sm text-gray-900 dark:text-white">
                                                            {transaction.shares.toLocaleString()} shares
                                                        </div>
                                                        <div className="text-xs text-gray-500 dark:text-gray-400">
                                                            @ {formatCurrency(transaction.price_per_share)}
                                                        </div>
                                                    </div>
                                                </td>
                                                <td className="px-4 py-4">
                                                    <div>
                                                        <div className="text-sm font-medium text-gray-900 dark:text-white">
                                                            {formatCurrency(transaction.total_amount)}
                                                        </div>
                                                        <div className="text-xs text-gray-500 dark:text-gray-400">
                                                            Now: {formatCurrency(transaction.current_amount)}
                                                        </div>
                                                    </div>
                                                </td>
                                                <td className="px-4 py-4">
                                                    <div className="flex items-center">
                                                        {transaction.is_realized ? (
                                                            // SELL transactions - show realized performance
                                                            <>
                                                                {(transaction.realized_profit_loss ?? 0) >= 0 ? (
                                                                    <TrendingUp className="h-4 w-4 text-green-500 mr-1" />
                                                                ) : (
                                                                    <TrendingDown className="h-4 w-4 text-red-500 mr-1" />
                                                                )}
                                                                <div>
                                                                    <div className={`text-sm font-medium ${
                                                                        (transaction.realized_profit_loss ?? 0) >= 0 ? 'text-green-600' : 'text-red-600'
                                                                    }`}>
                                                                        {formatCurrency(transaction.realized_profit_loss ?? 0)}
                                                                    </div>
                                                                    <div className="flex items-center gap-1">
                                                                        <div className={`text-xs ${
                                                                            (transaction.realized_profit_loss ?? 0) >= 0 ? 'text-green-500' : 'text-red-500'
                                                                        }`}>
                                                                            {formatPercentage(transaction.realized_profit_loss_percentage ?? 0)}
                                                                        </div>
                                                                        <span className="text-xs bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 px-1.5 py-0.5 rounded">
                                                                            Realized
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                            </>
                                                        ) : (
                                                            // BUY transactions - show current market performance
                                                            <>
                                                                {transaction.profit_loss >= 0 ? (
                                                                    <TrendingUp className="h-4 w-4 text-green-500 mr-1" />
                                                                ) : (
                                                                    <TrendingDown className="h-4 w-4 text-red-500 mr-1" />
                                                                )}
                                                                <div>
                                                                    <div className={`text-sm font-medium ${
                                                                        transaction.profit_loss >= 0 ? 'text-green-600' : 'text-red-600'
                                                                    }`}>
                                                                        {formatCurrency(transaction.profit_loss)}
                                                                    </div>
                                                                    <div className={`text-xs ${
                                                                        transaction.profit_loss >= 0 ? 'text-green-500' : 'text-red-500'
                                                                    }`}>
                                                                        {formatPercentage(transaction.profit_loss_percentage)}
                                                                    </div>
                                                                </div>
                                                            </>
                                                        )}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-4">
                                                    {transaction.has_funding_difference && transaction.broker_balance !== null ? (
                                                        <div className="flex items-center gap-1">
                                                            <Wallet className={`h-4 w-4 ${transaction.broker_balance >= 0 ? 'text-green-500' : 'text-red-500'}`} />
                                                            <div>
                                                                <div className={`text-sm font-medium ${
                                                                    transaction.broker_balance >= 0 ? 'text-green-600' : 'text-red-600'
                                                                }`}>
                                                                    {formatCurrency(Math.abs(transaction.broker_balance))}
                                                                </div>
                                                                <div className="text-xs text-gray-500 dark:text-gray-400">
                                                                    {transaction.broker_balance >= 0 ? 'Credit' : 'Owed'}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    ) : (
                                                        <span className="text-gray-400 text-sm">—</span>
                                                    )}
                                                </td>
                                                <td className="px-4 py-4">
                                                    <div className="flex items-center gap-2">
                                                        <Link
                                                            href={`/transactions/${transaction.id}/edit`}
                                                            className="text-blue-600 hover:text-blue-700 p-1"
                                                        >
                                                            <Edit className="h-4 w-4" />
                                                        </Link>
                                                        <button
                                                            onClick={() => handleDelete(transaction.id)}
                                                            className="text-red-600 hover:text-red-700 p-1"
                                                        >
                                                            <Trash2 className="h-4 w-4" />
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            {/* Mobile Cards - Shown on mobile and tablet */}
                            <div className="lg:hidden space-y-3">
                                {transactions.map((transaction) => (
                                    <div key={transaction.id} className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                                        <div className="flex items-start justify-between mb-3">
                                            <div>
                                                <div className="flex items-center gap-2">
                                                    <h3 className="text-lg font-semibold text-gray-900 dark:text-white">
                                                        {transaction.ticker.symbol}
                                                    </h3>
                                                    <span className={`inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${
                                                        transaction.transaction_type === 'buy' 
                                                            ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' 
                                                            : transaction.transaction_type === 'split'
                                                            ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200'
                                                            : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'
                                                    }`}>
                                                        {transaction.transaction_type.toUpperCase()}
                                                    </span>
                                                    {transaction.profit_loss >= 0 ? (
                                                        <TrendingUp className="h-4 w-4 text-green-500" />
                                                    ) : (
                                                        <TrendingDown className="h-4 w-4 text-red-500" />
                                                    )}
                                                </div>
                                                <p className="text-sm text-gray-500 dark:text-gray-400">
                                                    {new Date(transaction.transaction_date).toLocaleDateString()}
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Link
                                                    href={`/transactions/${transaction.id}/edit`}
                                                    className="text-blue-600 hover:text-blue-700 p-2"
                                                >
                                                    <Edit className="h-4 w-4" />
                                                </Link>
                                                <button
                                                    onClick={() => handleDelete(transaction.id)}
                                                    className="text-red-600 hover:text-red-700 p-2"
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <div className="grid grid-cols-2 gap-4 text-sm">
                                            <div>
                                                <p className="text-gray-500 dark:text-gray-400">Shares</p>
                                                <p className="font-medium text-gray-900 dark:text-white">
                                                    {transaction.shares.toLocaleString()}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-gray-500 dark:text-gray-400">Price/Share</p>
                                                <p className="font-medium text-gray-900 dark:text-white">
                                                    {formatCurrency(transaction.price_per_share)}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-gray-500 dark:text-gray-400">Total Amount</p>
                                                <p className="font-medium text-gray-900 dark:text-white">
                                                    {formatCurrency(transaction.total_amount)}
                                                </p>
                                            </div>
                                            <div>
                                                <p className="text-gray-500 dark:text-gray-400">Current Value</p>
                                                <p className="font-medium text-gray-900 dark:text-white">
                                                    {formatCurrency(transaction.current_amount)}
                                                </p>
                                            </div>
                                        </div>
                                        
                                        <div className="mt-4 pt-3 border-t border-gray-200 dark:border-gray-600">
                                            <div className="flex items-center justify-between">
                                                <span className="text-sm text-gray-500 dark:text-gray-400">
                                                    {transaction.is_realized ? 'Realized P&L' : 'Profit/Loss'}
                                                </span>
                                                <div className="text-right">
                                                    {transaction.is_realized ? (
                                                        // SELL transactions - show realized performance
                                                        <>
                                                            <div className={`text-sm font-medium ${
                                                                (transaction.realized_profit_loss ?? 0) >= 0 ? 'text-green-600' : 'text-red-600'
                                                            }`}>
                                                                {formatCurrency(transaction.realized_profit_loss ?? 0)}
                                                            </div>
                                                            <div className="flex items-center justify-end gap-1">
                                                                <div className={`text-xs ${
                                                                    (transaction.realized_profit_loss ?? 0) >= 0 ? 'text-green-500' : 'text-red-500'
                                                                }`}>
                                                                    {formatPercentage(transaction.realized_profit_loss_percentage ?? 0)}
                                                                </div>
                                                                <span className="text-xs bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 px-1.5 py-0.5 rounded">
                                                                    Realized
                                                                </span>
                                                            </div>
                                                        </>
                                                    ) : (
                                                        // BUY transactions - show current market performance
                                                        <>
                                                            <div className={`text-sm font-medium ${
                                                                transaction.profit_loss >= 0 ? 'text-green-600' : 'text-red-600'
                                                            }`}>
                                                                {formatCurrency(transaction.profit_loss)}
                                                            </div>
                                                            <div className={`text-xs ${
                                                                transaction.profit_loss >= 0 ? 'text-green-500' : 'text-red-500'
                                                            }`}>
                                                                {formatPercentage(transaction.profit_loss_percentage)}
                                                            </div>
                                                        </>
                                                    )}
                                                </div>
                                            </div>
                                            
                                            {/* Broker Balance - Mobile */}
                                            {transaction.has_funding_difference && transaction.broker_balance !== null && (
                                                <div className="flex items-center justify-between mt-2 pt-2 border-t border-gray-100 dark:border-gray-700">
                                                    <span className="text-sm text-gray-500 dark:text-gray-400 flex items-center gap-1">
                                                        <Wallet className="h-3 w-3" />
                                                        Broker Balance
                                                    </span>
                                                    <div className={`text-sm font-medium ${
                                                        transaction.broker_balance >= 0 ? 'text-green-600' : 'text-red-600'
                                                    }`}>
                                                        {formatCurrency(Math.abs(transaction.broker_balance))}
                                                        <span className="text-xs ml-1">
                                                            ({transaction.broker_balance >= 0 ? 'Credit' : 'Owed'})
                                                        </span>
                                                    </div>
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </>
                    ) : (
                        <div className="text-center py-12">
                            <div className="text-gray-400 mb-4">
                                <PlusCircle className="h-12 w-12 mx-auto" />
                            </div>
                            <h3 className="text-lg font-medium text-gray-900 dark:text-white mb-2">
                                No transactions yet
                            </h3>
                            <p className="text-gray-600 dark:text-gray-400 mb-4">
                                Get started by adding your first DSE stock transaction.
                            </p>
                            <Link
                                href="/transactions/create"
                                className="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors"
                            >
                                <PlusCircle className="h-4 w-4" />
                                Add Your First Transaction
                            </Link>
                        </div>
                    )}

                    {/* Pagination */}
                    {transactions.length > 0 && (
                        <div className="mt-6 flex items-center justify-between">
                            <div className="flex-1 flex justify-between sm:hidden">
                                {pagination.current_page > 1 ? (
                                    <Link
                                        href={buildUrlWithFilters(pagination.current_page - 1)}
                                        className="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                    >
                                        Previous
                                    </Link>
                                ) : (
                                    <span className="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-400 bg-gray-100 cursor-not-allowed">
                                        Previous
                                    </span>
                                )}
                                {pagination.has_more_pages ? (
                                    <Link
                                        href={buildUrlWithFilters(pagination.current_page + 1)}
                                        className="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                    >
                                        Next
                                    </Link>
                                ) : (
                                    <span className="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-400 bg-gray-100 cursor-not-allowed">
                                        Next
                                    </span>
                                )}
                            </div>
                            <div className="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                                <div>
                                    <p className="text-sm text-gray-700 dark:text-gray-300">
                                        Showing{' '}
                                        <span className="font-medium">{pagination.from}</span>
                                        {' '}to{' '}
                                        <span className="font-medium">{pagination.to}</span>
                                        {' '}of{' '}
                                        <span className="font-medium">{pagination.total}</span>
                                        {' '}results
                                    </p>
                                </div>
                                <div>
                                    <nav className="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                                        {pagination.current_page > 1 ? (
                                            <Link
                                                href={buildUrlWithFilters(pagination.current_page - 1)}
                                                className="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50"
                                            >
                                                <span className="sr-only">Previous</span>
                                                <svg className="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fillRule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clipRule="evenodd" />
                                                </svg>
                                            </Link>
                                        ) : (
                                            <span className="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 cursor-not-allowed">
                                                <span className="sr-only">Previous</span>
                                                <svg className="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fillRule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clipRule="evenodd" />
                                                </svg>
                                            </span>
                                        )}
                                        
                                        {/* Page numbers */}
                                        {(() => {
                                            const pages = [];
                                            const maxPagesToShow = 5;
                                            const halfRange = Math.floor(maxPagesToShow / 2);
                                            
                                            let startPage = Math.max(1, pagination.current_page - halfRange);
                                            let endPage = Math.min(pagination.last_page, startPage + maxPagesToShow - 1);
                                            
                                            // Adjust start page if we're near the end
                                            if (endPage - startPage + 1 < maxPagesToShow) {
                                                startPage = Math.max(1, endPage - maxPagesToShow + 1);
                                            }
                                            
                                            for (let pageNum = startPage; pageNum <= endPage; pageNum++) {
                                                pages.push(
                                                    pageNum === pagination.current_page ? (
                                                        <span
                                                            key={pageNum}
                                                            className="z-10 bg-blue-50 border-blue-500 text-blue-600 relative inline-flex items-center px-4 py-2 border text-sm font-medium"
                                                        >
                                                            {pageNum}
                                                        </span>
                                                    ) : (
                                                        <Link
                                                            key={pageNum}
                                                            href={buildUrlWithFilters(pageNum)}
                                                            className="bg-white border-gray-300 text-gray-500 hover:bg-gray-50 relative inline-flex items-center px-4 py-2 border text-sm font-medium"
                                                        >
                                                            {pageNum}
                                                        </Link>
                                                    )
                                                );
                                            }
                                            
                                            return pages;
                                        })()}

                                        {pagination.has_more_pages ? (
                                            <Link
                                                href={buildUrlWithFilters(pagination.current_page + 1)}
                                                className="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50"
                                            >
                                                <span className="sr-only">Next</span>
                                                <svg className="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fillRule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clipRule="evenodd" />
                                                </svg>
                                            </Link>
                                        ) : (
                                            <span className="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 cursor-not-allowed">
                                                <span className="sr-only">Next</span>
                                                <svg className="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fillRule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clipRule="evenodd" />
                                                </svg>
                                            </span>
                                        )}
                                    </nav>
                                </div>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
