import { formatCurrency, formatPercentage } from '@/lib/chargeCalculator';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { TrendingUp, TrendingDown, DollarSign, Activity, PlusCircle, BarChart3, PieChart } from 'lucide-react';
import PortfolioPieChart from '@/components/PortfolioPieChart';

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
    current_amount: number;
    profit_loss: number;
    profit_loss_percentage: number;
}

interface PortfolioSummary {
    total_investment: number;
    current_value: number;
    total_profit_loss: number;
    total_profit_loss_percentage: number;
    transaction_count: number;
    unique_tickers: number;
}

interface Holding {
    ticker_symbol: string;
    company_name: string;
    sector: string;
    total_shares: number;
    average_price: number;
    current_price: number;
    total_investment: number;
    current_value: number;
    profit_loss: number;
    profit_loss_percentage: number;
    portfolio_weight: number;
}

interface DashboardProps {
    summary: PortfolioSummary;
    top_performers: Transaction[];
    recent_transactions: Transaction[];
    holdings_by_ticker: Holding[];
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

export default function Dashboard({ summary, top_performers, recent_transactions, holdings_by_ticker }: DashboardProps) {
    const isProfitable = summary.total_profit_loss >= 0;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Investa - Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-6 overflow-x-auto">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-3xl font-bold text-gray-900 dark:text-white">Investa Portfolio Dashboard</h1>
                        <p className="text-gray-600 dark:text-gray-400 mt-1">Track your investment portfolio performance</p>
                    </div>
                    <Link
                        href="/transactions/create"
                        className="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors"
                    >
                        <PlusCircle className="h-4 w-4" />
                        Add Transaction
                    </Link>
                </div>

                {/* Summary Cards */}
                <div className="grid auto-rows-min gap-4 md:grid-cols-4">
                    <div className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Total Investment</p>
                                <p className="text-2xl font-bold text-gray-900 dark:text-white">
                                    {formatCurrency(summary.total_investment)}
                                </p>
                            </div>
                            <DollarSign className="h-8 w-8 text-blue-600" />
                        </div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Current Value</p>
                                <p className="text-2xl font-bold text-gray-900 dark:text-white">
                                    {formatCurrency(summary.current_value)}
                                </p>
                            </div>
                            <BarChart3 className="h-8 w-8 text-green-600" />
                        </div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Profit/Loss</p>
                                <p className={`text-2xl font-bold ${
                                    isProfitable ? 'text-green-600' : 'text-red-600'
                                }`}>
                                    {formatCurrency(summary.total_profit_loss)}
                                </p>
                                <p className={`text-sm ${
                                    isProfitable ? 'text-green-600' : 'text-red-600'
                                }`}>
                                    {formatPercentage(summary.total_profit_loss_percentage)}
                                </p>
                            </div>
                            {isProfitable ? (
                                <TrendingUp className="h-8 w-8 text-green-600" />
                            ) : (
                                <TrendingDown className="h-8 w-8 text-red-600" />
                            )}
                        </div>
                    </div>

                    <div className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-600 dark:text-gray-400">Portfolio Stats</p>
                                <p className="text-2xl font-bold text-gray-900 dark:text-white">
                                    {summary.unique_tickers}
                                </p>
                                <p className="text-sm text-gray-600 dark:text-gray-400">
                                    {summary.transaction_count} transactions
                                </p>
                            </div>
                            <Activity className="h-8 w-8 text-purple-600" />
                        </div>
                    </div>
                </div>

                {/* Recent Activity and Top Performers */}
                <div className="grid gap-6 md:grid-cols-2">
                    {/* Recent Transactions */}
                    <div className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                        <div className="flex items-center justify-between mb-4">
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Recent Transactions</h2>
                            <Link
                                href="/transactions"
                                className="text-blue-600 hover:text-blue-700 text-sm font-medium"
                            >
                                View All
                            </Link>
                        </div>
                        <div className="space-y-3">
                            {recent_transactions.length > 0 ? (
                                recent_transactions.map((transaction) => (
                                    <div key={transaction.id} className="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700 last:border-b-0">
                                        <div>
                                            <div className="flex items-center gap-2 mb-1">
                                                <p className="font-medium text-gray-900 dark:text-white">
                                                    {transaction.ticker.symbol}
                                                </p>
                                                <span className={`inline-flex items-center px-2 py-0.5 rounded text-xs font-medium ${
                                                    transaction.transaction_type === 'buy' 
                                                        ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' 
                                                        : 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'
                                                }`}>
                                                    {transaction.transaction_type.toUpperCase()}
                                                </span>
                                            </div>
                                            <p className="text-sm text-gray-600 dark:text-gray-400">
                                                {transaction.shares} shares @ {formatCurrency(transaction.price_per_share)}
                                            </p>
                                        </div>
                                        <div className="text-right">
                                            <p className="font-medium text-gray-900 dark:text-white">
                                                {formatCurrency(transaction.total_amount)}
                                            </p>
                                            <p className="text-sm text-gray-600 dark:text-gray-400">
                                                {new Date(transaction.transaction_date).toLocaleDateString()}
                                            </p>
                                        </div>
                                    </div>
                                ))
                            ) : (
                                <p className="text-gray-600 dark:text-gray-400 text-center py-4">
                                    No transactions yet. <Link href="/transactions/create" className="text-blue-600 hover:text-blue-700">Add your first transaction</Link>
                                </p>
                            )}
                        </div>
                    </div>

                    {/* Top Performers */}
                    <div className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-white mb-4">Top Performers</h2>
                        <div className="space-y-3">
                            {top_performers.length > 0 ? (
                                top_performers.map((transaction) => (
                                    <div key={transaction.id} className="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700 last:border-b-0">
                                        <div>
                                            <p className="font-medium text-gray-900 dark:text-white">
                                                {transaction.ticker.symbol}
                                            </p>
                                            <p className="text-sm text-gray-600 dark:text-gray-400">
                                                {transaction.shares} shares
                                            </p>
                                        </div>
                                        <div className="text-right">
                                            <p className={`font-medium ${
                                                transaction.profit_loss >= 0 ? 'text-green-600' : 'text-red-600'
                                            }`}>
                                                {formatCurrency(transaction.profit_loss)}
                                            </p>
                                            <p className={`text-sm ${
                                                transaction.profit_loss >= 0 ? 'text-green-600' : 'text-red-600'
                                            }`}>
                                                {formatPercentage(transaction.profit_loss_percentage)}
                                            </p>
                                        </div>
                                    </div>
                                ))
                            ) : (
                                <p className="text-gray-600 dark:text-gray-400 text-center py-4">
                                    No performance data available yet.
                                </p>
                            )}
                        </div>
                    </div>
                </div>

                {/* Portfolio Breakdown by Stock */}
                <div className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <div className="flex items-center justify-between mb-6">
                        <div className="flex items-center gap-2">
                            <PieChart className="h-5 w-5 text-blue-600" />
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Portfolio Breakdown by Stock</h2>
                        </div>
                        <Link
                            href="/transactions"
                            className="text-blue-600 hover:text-blue-700 text-sm font-medium"
                        >
                            View All Transactions
                        </Link>
                    </div>
                    
                    <PortfolioPieChart holdings={holdings_by_ticker} />
                </div>
            </div>
        </AppLayout>
    );
}
