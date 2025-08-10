import { formatCurrency, formatPercentage } from '@/lib/chargeCalculator';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { PlusCircle, Edit, Trash2, TrendingUp, TrendingDown } from 'lucide-react';

interface Transaction {
    id: number;
    ticker: {
        symbol: string;
        company_name: string;
    };
    transaction_type: 'buy' | 'sell';
    transaction_date: string;
    shares: number;
    price_per_share: number;
    total_amount: number;
    total_charges: number;
    current_amount: number;
    profit_loss: number;
    profit_loss_percentage: number;
}

interface TransactionsIndexProps {
    transactions: Transaction[];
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

export default function TransactionsIndex({ transactions }: TransactionsIndexProps) {
    const handleDelete = (id: number) => {
        if (confirm('Are you sure you want to delete this transaction?')) {
            router.delete(`/transactions/${id}`);
        }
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
                                                    </div>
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
                                                <span className="text-sm text-gray-500 dark:text-gray-400">Profit/Loss</span>
                                                <div className="text-right">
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
                                            </div>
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
                </div>
            </div>
        </AppLayout>
    );
}
