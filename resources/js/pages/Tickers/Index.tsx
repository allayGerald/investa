import { formatCurrency } from '@/lib/chargeCalculator';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm, router } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import { TrendingUp, Edit, Save, X, Search } from 'lucide-react';
import Pagination from '@/components/Pagination';
import PerPageSelector from '@/components/PerPageSelector';

interface Ticker {
    id: number;
    symbol: string;
    company_name: string;
    sector: string;
    current_price: number;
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
    search?: string;
}

interface TickersIndexProps {
    tickers: Ticker[];
    pagination: PaginationData;
    filters: Filters;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    {
        title: 'Price Management',
        href: '/tickers',
    },
];

export default function TickersIndex({ tickers, pagination, filters }: TickersIndexProps) {
    const [editingTicker, setEditingTicker] = useState<number | null>(null);
    const [bulkUpdateMode, setBulkUpdateMode] = useState(false);
    const [searchTerm, setSearchTerm] = useState(filters.search || '');
    const [searchTimeout, setSearchTimeout] = useState<NodeJS.Timeout | null>(null);
    
    const { data, setData, put, processing } = useForm({
        closing_price: '',
        price_date: new Date().toISOString().split('T')[0],
    });

    const { data: bulkData, setData: setBulkData, post: postBulk, processing: bulkProcessing } = useForm({
        updates: [] as Array<{ticker_id: number, closing_price: number, price_date: string}>,
    });

    // Handle search with debouncing
    useEffect(() => {
        if (searchTimeout) {
            clearTimeout(searchTimeout);
        }

        const timeout = setTimeout(() => {
            const url = new URL(window.location.href);
            if (searchTerm) {
                url.searchParams.set('search', searchTerm);
            } else {
                url.searchParams.delete('search');
            }
            url.searchParams.delete('page'); // Reset to first page when searching
            
            router.visit(url.toString(), {
                preserveState: true,
                preserveScroll: true,
            });
        }, 500);

        setSearchTimeout(timeout);

        return () => {
            if (timeout) clearTimeout(timeout);
        };
    }, [searchTerm]);

    const handleEditPrice = (ticker: Ticker) => {
        setEditingTicker(ticker.id);
        setData({
            closing_price: ticker.current_price.toString(),
            price_date: new Date().toISOString().split('T')[0],
        });
    };

    const handleSavePrice = (tickerId: number) => {
        put(`/tickers/${tickerId}/price`, {
            onSuccess: () => {
                setEditingTicker(null);
            },
        });
    };

    const handleCancelEdit = () => {
        setEditingTicker(null);
        setData({
            closing_price: '',
            price_date: new Date().toISOString().split('T')[0],
        });
    };

    const handleBulkUpdate = () => {
        const updates = tickers.map(ticker => ({
            ticker_id: ticker.id,
            closing_price: ticker.current_price,
            price_date: new Date().toISOString().split('T')[0],
        }));
        
        setBulkData('updates', updates);
        postBulk('/tickers/bulk-update-prices', {
            onSuccess: () => {
                setBulkUpdateMode(false);
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Price Management - Investa" />
            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-6 overflow-x-auto">
                {/* Header */}
                <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Price Management</h1>
                        <p className="text-gray-600 dark:text-gray-400 mt-1">Update current stock prices</p>
                    </div>
                    
                    {/* Search and Controls */}
                    <div className="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                        <div className="relative">
                            <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 h-4 w-4" />
                            <input
                                type="text"
                                placeholder="Search tickers..."
                                value={searchTerm}
                                onChange={(e) => setSearchTerm(e.target.value)}
                                className="pl-10 pr-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            />
                        </div>
                        <PerPageSelector currentPerPage={pagination.per_page} />
                        <div className="flex space-x-3">
                            <button
                                onClick={() => setBulkUpdateMode(!bulkUpdateMode)}
                                className="inline-flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-colors"
                            >
                                <TrendingUp className="h-4 w-4" />
                                {bulkUpdateMode ? 'Cancel Bulk Update' : 'Bulk Update Prices'}
                            </button>
                        </div>
                    </div>
                </div>

                {/* Bulk Update Notice */}
                {bulkUpdateMode && (
                    <div className="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                        <div className="flex items-center justify-between">
                            <div>
                                <h3 className="text-sm font-medium text-blue-900 dark:text-blue-100">Bulk Update Mode</h3>
                                <p className="text-sm text-blue-800 dark:text-blue-200 mt-1">
                                    Update all prices with today's date. Edit individual prices below before confirming.
                                </p>
                            </div>
                            <button
                                onClick={handleBulkUpdate}
                                disabled={bulkProcessing}
                                className="bg-blue-600 hover:bg-blue-700 disabled:bg-blue-400 text-white px-4 py-2 rounded-lg transition-colors"
                            >
                                {bulkProcessing ? 'Updating...' : 'Confirm Bulk Update'}
                            </button>
                        </div>
                    </div>
                )}

                {/* Tickers Table */}
                <div className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full">
                            <thead className="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Ticker
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Company
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Sector
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Current Price
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                {tickers.map((ticker) => (
                                    <tr key={ticker.id} className="hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <div className="text-sm font-medium text-gray-900 dark:text-white">
                                                {ticker.symbol}
                                            </div>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <div className="text-sm text-gray-900 dark:text-white">
                                                {ticker.company_name}
                                            </div>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            <span className="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                                {ticker.sector}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap">
                                            {editingTicker === ticker.id ? (
                                                <div className="flex items-center gap-2">
                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        value={data.closing_price}
                                                        onChange={e => setData('closing_price', e.target.value)}
                                                        className="w-32 px-2 py-1 text-sm border border-gray-300 dark:border-gray-600 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                        autoFocus
                                                    />
                                                    <input
                                                        type="date"
                                                        value={data.price_date}
                                                        onChange={e => setData('price_date', e.target.value)}
                                                        className="w-36 px-2 py-1 text-sm border border-gray-300 dark:border-gray-600 rounded focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                    />
                                                </div>
                                            ) : (
                                                <div className="text-sm font-medium text-gray-900 dark:text-white">
                                                    {formatCurrency(ticker.current_price)}
                                                </div>
                                            )}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            {editingTicker === ticker.id ? (
                                                <div className="flex items-center gap-2">
                                                    <button
                                                        onClick={() => handleSavePrice(ticker.id)}
                                                        disabled={processing}
                                                        className="text-green-600 hover:text-green-700 disabled:text-green-400"
                                                    >
                                                        <Save className="h-4 w-4" />
                                                    </button>
                                                    <button
                                                        onClick={handleCancelEdit}
                                                        className="text-gray-600 hover:text-gray-700"
                                                    >
                                                        <X className="h-4 w-4" />
                                                    </button>
                                                </div>
                                            ) : (
                                                <button
                                                    onClick={() => handleEditPrice(ticker)}
                                                    className="text-blue-600 hover:text-blue-700"
                                                >
                                                    <Edit className="h-4 w-4" />
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* Pagination */}
                <Pagination pagination={pagination} />

                {/* Help Section */}
                <div className="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4">
                    <h3 className="text-sm font-medium text-yellow-900 dark:text-yellow-100 mb-2">
                        Price Update Guidelines
                    </h3>
                    <ul className="text-sm text-yellow-800 dark:text-yellow-200 space-y-1">
                        <li>• Click the edit icon to update individual stock prices</li>
                        <li>• Use "Bulk Update Prices" to update all prices at once</li>
                        <li>• Price updates will automatically recalculate all portfolio profit/loss values</li>
                        <li>• Always use the most recent closing prices from DSE for accuracy</li>
                    </ul>
                </div>
            </div>
        </AppLayout>
    );
}
