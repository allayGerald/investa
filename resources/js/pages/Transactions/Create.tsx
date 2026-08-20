import { calculateDSECharges, calculateTotalAmount, formatCurrency, type ChargeBreakdown } from '@/lib/chargeCalculator';
import ChargeBreakdownComponent from '@/components/ChargeBreakdown';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import { Calculator, Info, Wallet } from 'lucide-react';

interface Ticker {
    id: number;
    symbol: string;
    company_name: string;
    current_price?: number;
}

interface CreateTransactionProps {
    tickers: Ticker[];
}

interface TransactionFormData extends Record<string, string> {
    ticker_id: string;
    transaction_type: string;
    transaction_date: string;
    shares: string;
    price_per_share: string;
    total_amount: string;
    total_charges: string;
    split_ratio_from: string;
    split_ratio_to: string;
    funded_amount: string;
    control_number: string;
    bank_reference: string;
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
    const { data, setData, post, processing, errors } = useForm({
        ticker_id: '',
        transaction_type: 'buy',
        transaction_date: new Date().toISOString().split('T')[0],
        shares: '',
        price_per_share: '',
        total_amount: '',
        total_charges: '',
        split_ratio_from: '',
        split_ratio_to: '',
        funded_amount: '',
        control_number: '',
        bank_reference: '',
    });

    const isSplit = data.transaction_type === 'split';

    const [chargeBreakdown, setChargeBreakdown] = useState<ChargeBreakdown | null>(null);
    const [useCalculatedCharges, setUseCalculatedCharges] = useState(true);
    const [showChargeBreakdown, setShowChargeBreakdown] = useState(false);
    const [hasFundingDifference, setHasFundingDifference] = useState(false);

    useEffect(() => {
        if (isSplit) {
            setData(prev => ({
                ...prev,
                price_per_share: '0',
                total_amount: '0',
                total_charges: '0',
            }));
            setChargeBreakdown(null);
        }
    }, [isSplit]);

    // Calculate charges when shares or price changes
    useEffect(() => {
        if (isSplit) return;
        if (data.shares && data.price_per_share) {
            const shares = parseFloat(data.shares);
            const pricePerShare = parseFloat(data.price_per_share);
            
            if (!isNaN(shares) && !isNaN(pricePerShare) && shares > 0 && pricePerShare > 0) {
                const grossAmount = shares * pricePerShare;
                const charges = calculateDSECharges(grossAmount);
                setChargeBreakdown(charges);
                
                if (useCalculatedCharges) {
                    const transactionType = data.transaction_type as 'buy' | 'sell';
                    const totalAmount = calculateTotalAmount(grossAmount, charges.total, transactionType);
                    setData(prev => ({
                        ...prev,
                        total_charges: charges.total.toString(),
                        total_amount: totalAmount.toString(),
                    }));
                }
            }
        } else {
            setChargeBreakdown(null);
        }
    }, [data.shares, data.price_per_share, data.transaction_type, useCalculatedCharges]);

    // Back-calculate charges when user enters total_amount manually (useCalculatedCharges = false)
    useEffect(() => {
        if (data.shares && data.price_per_share && data.total_amount && !useCalculatedCharges) {
            const shares = parseFloat(data.shares);
            const pricePerShare = parseFloat(data.price_per_share);
            const totalAmount = parseFloat(data.total_amount);
            
            if (!isNaN(shares) && !isNaN(pricePerShare) && !isNaN(totalAmount)) {
                const grossAmount = shares * pricePerShare;
                const transactionType = data.transaction_type as 'buy' | 'sell';
                
                // Back-calculate charges from total_amount
                // For buy: total_amount = gross + charges → charges = total_amount - gross
                // For sell: total_amount = gross - charges → charges = gross - total_amount
                const calculatedCharges = transactionType === 'buy' 
                    ? totalAmount - grossAmount 
                    : grossAmount - totalAmount;
                
                if (calculatedCharges >= 0) {
                    setData(prev => ({
                        ...prev,
                        total_charges: calculatedCharges.toFixed(2),
                    }));
                }
            }
        }
    }, [data.total_amount, data.shares, data.price_per_share, data.transaction_type, useCalculatedCharges]);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/transactions');
    };

    const selectedTicker = tickers.find(t => t.id.toString() === data.ticker_id);
    const grossAmount = data.shares && data.price_per_share 
        ? parseFloat(data.shares) * parseFloat(data.price_per_share) 
        : 0;
    
    // Calculate broker balance (difference between funded amount and transaction cost)
    const brokerBalance = data.funded_amount && data.total_amount
        ? parseFloat(data.funded_amount) - parseFloat(data.total_amount)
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

                                {/* Transaction Type */}
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Transaction Type
                                    </label>
                                    <select
                                        value={data.transaction_type}
                                        onChange={e => setData('transaction_type', e.target.value)}
                                        className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                        required
                                    >
                                        <option value="buy">Buy</option>
                                        <option value="sell">Sell</option>
                                        <option value="split">Stock Split</option>
                                    </select>
                                    {errors.transaction_type && (
                                        <p className="text-red-600 text-sm mt-1">{errors.transaction_type}</p>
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

                                {/* Split Ratio Fields */}
                                {isSplit && (
                                    <div className="grid gap-4 md:grid-cols-2">
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Split Ratio (From)
                                            </label>
                                            <input
                                                type="number"
                                                min="1"
                                                value={data.split_ratio_from}
                                                onChange={e => setData('split_ratio_from', e.target.value)}
                                                className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                placeholder="e.g., 1"
                                                required
                                            />
                                            {errors.split_ratio_from && (
                                                <p className="text-red-600 text-sm mt-1">{errors.split_ratio_from}</p>
                                            )}
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                Split Ratio (To)
                                            </label>
                                            <input
                                                type="number"
                                                min="1"
                                                value={data.split_ratio_to}
                                                onChange={e => setData('split_ratio_to', e.target.value)}
                                                className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                placeholder="e.g., 2"
                                                required
                                            />
                                            {errors.split_ratio_to && (
                                                <p className="text-red-600 text-sm mt-1">{errors.split_ratio_to}</p>
                                            )}
                                        </div>
                                    </div>
                                )}

                                {/* Shares and Price */}
                                <div className={`grid gap-4 ${isSplit ? '' : 'md:grid-cols-2'}`}>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                            {isSplit ? 'New Shares Received' : data.transaction_type === 'buy' ? 'Shares to Buy' : 'Shares to Sell'}
                                        </label>
                                        <input
                                            type="number"
                                            min="1"
                                            value={data.shares}
                                            onChange={e => setData('shares', e.target.value)}
                                            className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                            placeholder={isSplit ? 'Additional shares received' : 'e.g., 100'}
                                            required
                                        />
                                        {errors.shares && (
                                            <p className="text-red-600 text-sm mt-1">{errors.shares}</p>
                                        )}
                                    </div>

                                    {!isSplit && (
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
                                    )}
                                </div>

                                {/* Gross Amount Display */}
                                {!isSplit && grossAmount > 0 && (
                                    <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                                        <p className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                            Gross Amount: <span className="text-lg font-bold">{formatCurrency(grossAmount)}</span>
                                        </p>
                                    </div>
                                )}

                                {/* Charges Section */}
                                {!isSplit && <div className="space-y-4">
                                    <div className="flex items-center justify-between">
                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                            {useCalculatedCharges ? 'Total Charges (TZS)' : 'Total Charges (TZS) - Calculated'}
                                        </label>
                                        {chargeBreakdown && useCalculatedCharges && (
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
                                        disabled={useCalculatedCharges || !useCalculatedCharges}
                                        className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white bg-gray-100 dark:bg-gray-600 cursor-not-allowed"
                                        placeholder="e.g., 234435.20"
                                        required
                                    />
                                    {errors.total_charges && (
                                        <p className="text-red-600 text-sm mt-1">{errors.total_charges}</p>
                                    )}
                                    {!useCalculatedCharges && (
                                        <p className="text-xs text-blue-600 dark:text-blue-400">
                                            Charges will be calculated from Transaction Cost below
                                        </p>
                                    )}
                                    
                                    {/* Charge Breakdown Info */}
                                    {chargeBreakdown && showChargeBreakdown && useCalculatedCharges && (
                                        <div className="mt-2 text-sm text-blue-600 dark:text-blue-400 lg:hidden">
                                            💡 Detailed breakdown shown below
                                        </div>
                                    )}
                                    {chargeBreakdown && showChargeBreakdown && useCalculatedCharges && (
                                        <div className="mt-2 text-sm text-blue-600 dark:text-blue-400 hidden lg:block">
                                            💡 Detailed breakdown shown in sidebar →
                                        </div>
                                    )}
                                </div>}

                                {/* Transaction Cost (Total Amount) */}
                                {!isSplit && (
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        {data.transaction_type === 'buy' ? 'Transaction Cost (TZS)' : 'Amount Received (TZS)'}
                                    </label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={data.total_amount}
                                        onChange={e => setData('total_amount', e.target.value)}
                                        disabled={useCalculatedCharges}
                                        className={`w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white ${useCalculatedCharges ? 'bg-gray-100 dark:bg-gray-600 cursor-not-allowed' : ''}`}
                                        placeholder="e.g., 9994435.20"
                                        required
                                    />
                                    {errors.total_amount && (
                                        <p className="text-red-600 text-sm mt-1">{errors.total_amount}</p>
                                    )}
                                    <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                        {useCalculatedCharges 
                                            ? (data.transaction_type === 'buy' 
                                                ? 'Auto-calculated: Gross Amount + Charges' 
                                                : 'Auto-calculated: Gross Amount - Charges')
                                            : 'Enter the actual transaction cost from your statement'
                                        }
                                    </p>
                                </div>
                                )}

                                {/* Funding Difference Section - Only for Buy transactions */}
                                {data.transaction_type === 'buy' && (
                                    <div className="border-t border-gray-200 dark:border-gray-700 pt-6">
                                        <div className="flex items-center gap-3 mb-4">
                                            <input
                                                type="checkbox"
                                                id="hasFundingDifference"
                                                checked={hasFundingDifference}
                                                onChange={e => {
                                                    setHasFundingDifference(e.target.checked);
                                                    if (!e.target.checked) {
                                                        setData(prev => ({
                                                            ...prev,
                                                            funded_amount: '',
                                                            control_number: '',
                                                            bank_reference: '',
                                                        }));
                                                    }
                                                }}
                                                className="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                            />
                                            <label htmlFor="hasFundingDifference" className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                                Amount funded differs from transaction cost
                                            </label>
                                        </div>

                                        {hasFundingDifference && (
                                            <div className="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4 space-y-4">
                                                <div className="flex items-center gap-2 text-blue-700 dark:text-blue-300 mb-2">
                                                    <Wallet className="h-4 w-4" />
                                                    <span className="text-sm font-medium">Payment Details</span>
                                                </div>

                                                <div>
                                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                        Amount Funded (TZS)
                                                    </label>
                                                    <input
                                                        type="number"
                                                        step="0.01"
                                                        min="0"
                                                        value={data.funded_amount}
                                                        onChange={e => setData('funded_amount', e.target.value)}
                                                        className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                        placeholder="Amount paid to broker"
                                                    />
                                                    {errors.funded_amount && (
                                                        <p className="text-red-600 text-sm mt-1">{errors.funded_amount}</p>
                                                    )}
                                                </div>

                                                <div className="grid gap-4 md:grid-cols-2">
                                                    <div>
                                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                            Control Number
                                                        </label>
                                                        <input
                                                            type="text"
                                                            value={data.control_number}
                                                            onChange={e => setData('control_number', e.target.value)}
                                                            className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                            placeholder="e.g., 998550111111"
                                                        />
                                                        {errors.control_number && (
                                                            <p className="text-red-600 text-sm mt-1">{errors.control_number}</p>
                                                        )}
                                                    </div>

                                                    <div>
                                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                                            Bank Reference
                                                        </label>
                                                        <input
                                                            type="text"
                                                            value={data.bank_reference}
                                                            onChange={e => setData('bank_reference', e.target.value)}
                                                            className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white"
                                                            placeholder="e.g., TIB-98765"
                                                        />
                                                        {errors.bank_reference && (
                                                            <p className="text-red-600 text-sm mt-1">{errors.bank_reference}</p>
                                                        )}
                                                    </div>
                                                </div>

                                                {/* Broker Balance Display */}
                                                {brokerBalance !== 0 && (
                                                    <div className={`p-3 rounded-lg ${brokerBalance > 0 ? 'bg-green-100 dark:bg-green-900/30' : 'bg-red-100 dark:bg-red-900/30'}`}>
                                                        <p className={`text-sm font-medium ${brokerBalance > 0 ? 'text-green-700 dark:text-green-300' : 'text-red-700 dark:text-red-300'}`}>
                                                            {brokerBalance > 0 
                                                                ? `💰 Balance at Broker: ${formatCurrency(brokerBalance)}`
                                                                : `⚠️ Underfunded by: ${formatCurrency(Math.abs(brokerBalance))}`
                                                            }
                                                        </p>
                                                    </div>
                                                )}
                                            </div>
                                        )}
                                    </div>
                                )}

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
