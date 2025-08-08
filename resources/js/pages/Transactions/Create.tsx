import { calculateDSECharges, formatCurrency, type ChargeBreakdown } from '@/lib/chargeCalculator';
import ChargeBreakdownComponent from '@/components/ChargeBreakdown';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import { Calculator, Info, ChevronDown, ChevronUp } from 'lucide-react';

interface Ticker {
    id: number;
    symbol: string;
    company_name: string;
    current_price?: number;
}

interface CreateTransactionProps {
    tickers: Ticker[];
}

interface TransactionFormData {
    ticker_id: string;
    transaction_date: string;
    shares_bought: string;
    price_per_share: string;
    total_amount_paid: string;
    total_charges: string;
    [key: string]: string;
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
    {
        title: 'Add Transaction',
        href: '/transactions/create',
    },
];

export default function CreateTransaction({ tickers }: CreateTransactionProps) {
    const { data, setData, post, processing, errors } = useForm<TransactionFormData>({
        ticker_id: '',
        transaction_date: new Date().toISOString().split('T')[0],
        shares_bought: '',
        price_per_share: '',
        total_amount_paid: '',
        total_charges: '',
    });

    const [chargeBreakdown, setChargeBreakdown] = useState<ChargeBreakdown | null>(null);
    const [useCalculatedCharges, setUseCalculatedCharges] = useState(true);
    const [showChargeBreakdown, setShowChargeBreakdown] = useState(false);

    // Calculate charges when shares or price changes
    useEffect(() => {
        if (data.shares_bought && data.price_per_share) {
            const shares = parseFloat(data.shares_bought);
            const pricePerShare = parseFloat(data.price_per_share);
            
            if (!isNaN(shares) && !isNaN(pricePerShare) && shares > 0 && pricePerShare > 0) {
                const grossAmount = shares * pricePerShare;
                const charges = calculateDSECharges(grossAmount);
                setChargeBreakdown(charges);
                
                if (useCalculatedCharges) {
                    setData(prev => ({
                        ...prev,
                        total_charges: charges.total.toString(),
                        total_amount_paid: (grossAmount + charges.total).toString(),
                    }));
                }
            }
        } else {
            setChargeBreakdown(null);
        }
    }, [data.shares_bought, data.price_per_share, useCalculatedCharges]);

    // Update total amount when charges change manually
    useEffect(() => {
        if (data.shares_bought && data.price_per_share && data.total_charges && !useCalculatedCharges) {
            const shares = parseFloat(data.shares_bought);
            const pricePerShare = parseFloat(data.price_per_share);
            const charges = parseFloat(data.total_charges);
            
            if (!isNaN(shares) && !isNaN(pricePerShare) && !isNaN(charges)) {
                const grossAmount = shares * pricePerShare;
                setData(prev => ({
                    ...prev,
                    total_amount_paid: (grossAmount + charges).toString(),
                }));
            }
        }
    }, [data.total_charges, useCalculatedCharges]);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/transactions');
    };

    const selectedTicker = tickers.find(t => t.id.toString() === data.ticker_id);
    const grossAmount = data.shares_bought && data.price_per_share 
        ? parseFloat(data.shares_bought) * parseFloat(data.price_per_share) 
        : 0;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Add Transaction - Investa" />
            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-6 overflow-x-auto">
                {/* Header */}
                <div>
                    <h1 className="text-3xl font-bold text-gray-900 dark:text-white">Add New Transaction</h1>
                    <p className="text-gray-600 dark:text-gray-400 mt-1">Record a new DSE stock purchase</p>
                </div>

                <div className={`grid gap-6 ${showChargeBreakdown && chargeBreakdown ? 'grid-cols-1 lg:grid-cols-3' : 'grid-cols-1'}`}>
                    {/* Transaction Form */}
                    <div className={showChargeBreakdown && chargeBreakdown ? 'lg:col-span-2' : 'max-w-2xl mx-auto w-full'}>
                        <div className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                            <form onSubmit={handleSubmit} className="space-y-6">
                                {/* Ticker Selection */}
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Stock Ticker
                                    </label>
                                    <select
                                        value={data.ticker_id}
                                        onChange={e => setData('ticker_id', e.target.value)}
                                        className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                        required
                                    >
                                        <option value="">Select a ticker...</option>
                                        {tickers.map(ticker => (
                                            <option key={ticker.id} value={ticker.id}>
                                                {ticker.symbol} - {ticker.company_name}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.ticker_id && (
                                        <p className="text-red-600 text-sm mt-1">{errors.ticker_id}</p>
                                    )}
                                </div>

                                {/* Transaction Date */}
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Transaction Date
                                    </label>
                                    <input
                                        type="date"
                                        value={data.transaction_date}
                                        onChange={e => setData('transaction_date', e.target.value)}
                                        className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                        required
                                    />
                                    {errors.transaction_date && (
                                        <p className="text-red-600 text-sm mt-1">{errors.transaction_date}</p>
                                    )}
                                </div>

                                {/* Shares and Price */}
                                <div className="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Shares Bought
                                        </label>
                                        <input
                                            type="number"
                                            min="1"
                                            value={data.shares_bought}
                                            onChange={e => setData('shares_bought', e.target.value)}
                                            className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                            placeholder="e.g., 100"
                                            required
                                        />
                                        {errors.shares_bought && (
                                            <p className="text-red-600 text-sm mt-1">{errors.shares_bought}</p>
                                        )}
                                    </div>

                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            Price per Share (TZS)
                                        </label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            value={data.price_per_share}
                                            onChange={e => setData('price_per_share', e.target.value)}
                                            className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                            placeholder="e.g., 1330.00"
                                            required
                                        />
                                        {errors.price_per_share && (
                                            <p className="text-red-600 text-sm mt-1">{errors.price_per_share}</p>
                                        )}
                                        {selectedTicker?.current_price && (
                                            <p className="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                                Current price: {formatCurrency(selectedTicker.current_price)}
                                            </p>
                                        )}
                                    </div>
                                </div>

                                {/* Gross Amount Display */}
                                {grossAmount > 0 && (
                                    <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                                        <p className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Gross Amount: <span className="text-lg font-bold">{formatCurrency(grossAmount)}</span>
                                        </p>
                                    </div>
                                )}

                                {/* Charges Section */}
                                <div className="space-y-4">
                                    <div className="flex items-center justify-between">
                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Total Charges (TZS)
                                        </label>
                                        {chargeBreakdown && (
                                            <button
                                                type="button"
                                                onClick={() => setShowChargeBreakdown(!showChargeBreakdown)}
                                                className="text-blue-600 hover:text-blue-700 text-sm flex items-center gap-1"
                                            >
                                                <Calculator className="h-4 w-4" />
                                                {showChargeBreakdown ? 'Hide' : 'Show'} Breakdown
                                            </button>
                                        )}
                                    </div>

                                    <div className="flex items-center gap-3">
                                        <input
                                            type="checkbox"
                                            id="useCalculated"
                                            checked={useCalculatedCharges}
                                            onChange={e => setUseCalculatedCharges(e.target.checked)}
                                            className="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                        />
                                        <label htmlFor="useCalculated" className="text-sm text-gray-700 dark:text-gray-300">
                                            Use calculated DSE charges
                                        </label>
                                    </div>

                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={data.total_charges}
                                        onChange={e => setData('total_charges', e.target.value)}
                                        disabled={useCalculatedCharges}
                                        className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white disabled:bg-gray-100 dark:disabled:bg-gray-600 disabled:cursor-not-allowed"
                                        placeholder="e.g., 234435.20"
                                        required
                                    />
                                    {errors.total_charges && (
                                        <p className="text-red-600 text-sm mt-1">{errors.total_charges}</p>
                                    )}
                                    
                                    {/* Charge Breakdown Info */}
                                    {chargeBreakdown && showChargeBreakdown && (
                                        <div className="mt-2 text-sm text-blue-600 dark:text-blue-400 lg:hidden">
                                            💡 Detailed breakdown shown below
                                        </div>
                                    )}
                                    {chargeBreakdown && showChargeBreakdown && (
                                        <div className="mt-2 text-sm text-blue-600 dark:text-blue-400 hidden lg:block">
                                            💡 Detailed breakdown shown in sidebar →
                                        </div>
                                    )}
                                </div>

                                {/* Total Amount Paid */}
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Total Amount Paid (TZS)
                                    </label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={data.total_amount_paid}
                                        onChange={e => setData('total_amount_paid', e.target.value)}
                                        className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                        placeholder="e.g., 9994435.20"
                                        required
                                    />
                                    {errors.total_amount_paid && (
                                        <p className="text-red-600 text-sm mt-1">{errors.total_amount_paid}</p>
                                    )}
                                </div>

                                {/* Submit Button */}
                                <div className="flex gap-4">
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className="flex-1 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-400 text-white px-4 py-2 rounded-lg transition-colors"
                                    >
                                        {processing ? 'Adding Transaction...' : 'Add Transaction'}
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => window.history.back()}
                                        className="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                                    >
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {/* Charge Breakdown Sidebar */}
                    {showChargeBreakdown && chargeBreakdown && (
                        <div className="space-y-6">
                            <div className="sticky top-6">
                                <ChargeBreakdownComponent breakdown={chargeBreakdown} />
                            </div>
                        </div>
                    )}

                    {/* Mobile Charge Breakdown */}
                    {showChargeBreakdown && chargeBreakdown && (
                        <div className="lg:hidden">
                            <ChargeBreakdownComponent breakdown={chargeBreakdown} />
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
