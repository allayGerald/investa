import { formatCurrency, formatPercentage } from '@/lib/chargeCalculator';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, TrendingUp, TrendingDown, Pencil } from 'lucide-react';
import { useState, useEffect } from 'react';
import Pagination from '@/components/Pagination';
import PerPageSelector from '@/components/PerPageSelector';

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

interface StockInfo {
    symbol: string;
    company_name: string;
    sector: string;
}

interface StockTransactionsProps {
    transactions: Transaction[];
    pagination: PaginationData;
    stock_info: StockInfo;
    ticker_id: number;
}

export default function StockTransactions({ 
    transactions, 
    pagination, 
    stock_info, 
    ticker_id 
}: StockTransactionsProps) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Stocks', href: '/dashboard' },
        { title: stock_info.symbol, href: `/stocks/${ticker_id}` },
        { title: 'All Transactions', href: '' }
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${stock_info.symbol} Transactions - Investa`} />

            <div className="space-y-6">
                {/* Header Section */}
                <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center space-x-4">
                            <button 
                                onClick={() => router.visit(`/stocks/${ticker_id}`)}
                                className="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                            >
                                <ArrowLeft className="h-5 w-5 text-gray-600 dark:text-gray-400" />
                            </button>
                            <div>
                                <div className="flex items-center space-x-3">
                                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                                        {stock_info.symbol} Transactions
                                    </h1>
                                </div>
                                <p className="text-gray-600 dark:text-gray-300 mt-1">{stock_info.company_name}</p>
                            </div>
                        </div>
                        <div className="flex items-center space-x-4">
                            <PerPageSelector currentPerPage={pagination.per_page} />
                        </div>
                    </div>
                </div>

                {/* Transactions Table */}
                <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700">
                    <div className="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                        <h3 className="text-lg font-semibold text-gray-900 dark:text-white">
                            All Transactions ({pagination.total})
                        </h3>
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
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Performance
                                    </th>
                                    <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                {transactions.map((transaction) => {
                                    const isProfit = transaction.profit_loss >= 0;
                                    const profitColor = isProfit ? 'text-green-600' : 'text-red-600';
                                    const ProfitIcon = isProfit ? TrendingUp : TrendingDown;
                                    
                                    return (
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
                                            <td className="px-6 py-4 whitespace-nowrap">
                                                <div className="bg-gray-50 dark:bg-gray-800 p-3 rounded-lg min-w-[200px]">
                                                    <div className="flex justify-between items-center mb-2">
                                                        <span className="text-sm font-medium text-gray-900 dark:text-gray-100">Performance</span>
                                                        <div className="flex items-center space-x-1">
                                                            <span className={`text-sm font-semibold ${profitColor}`}>
                                                                {formatPercentage(transaction.profit_loss_percentage)}
                                                            </span>
                                                            <ProfitIcon className={`h-4 w-4 ${profitColor}`} />
                                                        </div>
                                                    </div>
                                                    
                                                    <div className="space-y-1 text-xs">
                                                        <div className="flex justify-between">
                                                            <span className="text-gray-600 dark:text-gray-400">Market Value:</span>
                                                            <span className="text-gray-900 dark:text-gray-100 font-medium">
                                                                {formatCurrency(transaction.current_amount)}
                                                            </span>
                                                        </div>
                                                        <div className="flex justify-between">
                                                            <span className="text-gray-600 dark:text-gray-400">Total Invested:</span>
                                                            <span className="text-gray-900 dark:text-gray-100">
                                                                {formatCurrency(transaction.total_amount)}
                                                            </span>
                                                        </div>
                                                        <div className="flex justify-between border-t border-gray-200 dark:border-gray-700 pt-1 mt-1">
                                                            <span className="font-medium text-gray-900 dark:text-gray-100">Unrealized P&L:</span>
                                                            <span className={`font-medium ${profitColor}`}>
                                                                {formatCurrency(transaction.profit_loss)}
                                                            </span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div className="mt-2 text-xs text-gray-500 dark:text-gray-400 italic">
                                                        *Gross P&L (excludes potential selling charges)
                                                    </div>
                                                </div>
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
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                    
                    {/* Pagination */}
                    <Pagination pagination={pagination} />
                </div>

                {/* Summary Stats */}
                <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Total Transactions</p>
                                <p className="text-2xl font-bold text-gray-900 dark:text-white mt-2">
                                    {pagination.total}
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Buy Transactions</p>
                                <p className="text-2xl font-bold text-green-600 mt-2">
                                    {transactions.filter(t => t.transaction_type === 'buy').length}
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div className="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Sell Transactions</p>
                                <p className="text-2xl font-bold text-red-600 mt-2">
                                    {transactions.filter(t => t.transaction_type === 'sell').length}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
