import React, { useState, useEffect, useCallback } from 'react';
import { Calculator, TrendingUp, TrendingDown, DollarSign, Target, BarChart3, ArrowRightLeft, Loader2, Layers } from 'lucide-react';
import { formatCurrency, formatPercentage, calculateDSECharges } from '@/lib/chargeCalculator';
import Modal from './Modal';
import axios from 'axios';

interface StockHolding {
    ticker_id: number;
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

interface WhatIfSellCalculatorProps {
    holdings: StockHolding[];
    isOpen: boolean;
    onClose: () => void;
}

interface ProjectedSellMetrics {
    sharesToSell: number;
    sellPrice: number;
    grossProceeds: number;
    sellCharges: number;
    netProceeds: number;
    costBasis: number;
    buyChargesAllocated: number;
    realizedProfitLoss: number;
    realizedProfitLossPercentage: number;
    isProfit: boolean;
    remainingShares: number;
    remainingInvestment: number;
    method: 'average' | 'fifo';
    lotsUsed?: Array<{
        transaction_id: number;
        date: string;
        shares_used: number;
        price_per_share: number;
        cost_basis: number;
        charges_allocated: number;
    }>;
}

type CostBasisMethod = 'average' | 'fifo';

export default function WhatIfSellCalculator({ 
    holdings,
    isOpen,
    onClose
}: WhatIfSellCalculatorProps) {
    const [selectedTicker, setSelectedTicker] = useState<StockHolding | null>(null);
    const [sharesToSell, setSharesToSell] = useState<number>(0);
    const [sellPrice, setSellPrice] = useState<number>(0);
    const [projectedMetrics, setProjectedMetrics] = useState<ProjectedSellMetrics | null>(null);
    const [costBasisMethod, setCostBasisMethod] = useState<CostBasisMethod>('average');
    const [isLoadingFifo, setIsLoadingFifo] = useState(false);
    const [fifoError, setFifoError] = useState<string | null>(null);

    // Reset form when modal opens or ticker changes
    useEffect(() => {
        if (isOpen && holdings.length > 0 && !selectedTicker) {
            setSelectedTicker(holdings[0]);
            setSellPrice(holdings[0].current_price);
        }
    }, [isOpen, holdings]);

    useEffect(() => {
        if (selectedTicker) {
            setSellPrice(selectedTicker.current_price);
            setSharesToSell(0);
            setProjectedMetrics(null);
            setFifoError(null);
        }
    }, [selectedTicker]);

    // Calculate using Average Cost method (client-side)
    const calculateAverageCost = useCallback(() => {
        if (!selectedTicker || sharesToSell <= 0 || sellPrice <= 0) {
            setProjectedMetrics(null);
            return;
        }

        const validShares = Math.min(sharesToSell, selectedTicker.total_shares);
        const grossProceeds = validShares * sellPrice;
        const sellChargesBreakdown = calculateDSECharges(grossProceeds);
        const sellCharges = sellChargesBreakdown.total;
        const netProceeds = grossProceeds - sellCharges;
        
        const costBasisPerShare = selectedTicker.total_investment / selectedTicker.total_shares;
        const costBasis = validShares * costBasisPerShare;
        const estimatedBuyChargesRate = 0.025;
        const buyChargesAllocated = costBasis * estimatedBuyChargesRate;
        
        const totalCostBasis = costBasis + buyChargesAllocated;
        const realizedProfitLoss = netProceeds - totalCostBasis;
        const realizedProfitLossPercentage = totalCostBasis > 0 
            ? (realizedProfitLoss / totalCostBasis) * 100 
            : 0;
        
        const remainingShares = selectedTicker.total_shares - validShares;
        const remainingInvestment = selectedTicker.total_investment - costBasis;

        setProjectedMetrics({
            sharesToSell: validShares,
            sellPrice,
            grossProceeds,
            sellCharges,
            netProceeds,
            costBasis,
            buyChargesAllocated,
            realizedProfitLoss,
            realizedProfitLossPercentage,
            isProfit: realizedProfitLoss >= 0,
            remainingShares,
            remainingInvestment,
            method: 'average',
        });
    }, [selectedTicker, sharesToSell, sellPrice]);

    // Calculate using FIFO method (server-side API call)
    const calculateFifo = useCallback(async () => {
        if (!selectedTicker || sharesToSell <= 0 || sellPrice <= 0) {
            setProjectedMetrics(null);
            return;
        }

        setIsLoadingFifo(true);
        setFifoError(null);

        try {
            const response = await axios.post('/api/realized-profit-loss/calculate-fifo', {
                ticker_id: selectedTicker.ticker_id,
                shares: Math.min(sharesToSell, selectedTicker.total_shares),
                sell_price: sellPrice,
            });

            const data = response.data;

            if (!data.success) {
                setFifoError(data.error || 'Failed to calculate FIFO');
                setProjectedMetrics(null);
                return;
            }

            const remainingInvestment = selectedTicker.total_investment - data.cost_basis;

            setProjectedMetrics({
                sharesToSell: data.shares_to_sell,
                sellPrice: data.sell_price,
                grossProceeds: data.gross_proceeds,
                sellCharges: data.sell_charges,
                netProceeds: data.net_proceeds,
                costBasis: data.cost_basis,
                buyChargesAllocated: data.buy_charges_allocated,
                realizedProfitLoss: data.realized_profit_loss,
                realizedProfitLossPercentage: data.realized_profit_loss_percentage,
                isProfit: data.is_profit,
                remainingShares: data.remaining_shares,
                remainingInvestment,
                method: 'fifo',
                lotsUsed: data.lots_used,
            });
        } catch (error: any) {
            console.error('FIFO calculation error:', error);
            setFifoError(error.response?.data?.message || 'Failed to calculate FIFO. Please try again.');
            setProjectedMetrics(null);
        } finally {
            setIsLoadingFifo(false);
        }
    }, [selectedTicker, sharesToSell, sellPrice]);

    // Calculate projected metrics when inputs or method change
    useEffect(() => {
        if (!selectedTicker || sharesToSell <= 0 || sellPrice <= 0) {
            setProjectedMetrics(null);
            return;
        }

        if (costBasisMethod === 'average') {
            calculateAverageCost();
        } else {
            calculateFifo();
        }
    }, [selectedTicker, sharesToSell, sellPrice, costBasisMethod, calculateAverageCost, calculateFifo]);

    const handleTickerChange = (tickerId: number) => {
        const ticker = holdings.find(h => h.ticker_id === tickerId);
        if (ticker) {
            setSelectedTicker(ticker);
        }
    };

    const handleSellAll = () => {
        if (selectedTicker) {
            setSharesToSell(selectedTicker.total_shares);
        }
    };

    const profitColor = projectedMetrics?.isProfit ? 'text-green-600' : 'text-red-600';
    const profitBg = projectedMetrics?.isProfit ? 'bg-green-50 dark:bg-green-900/20' : 'bg-red-50 dark:bg-red-900/20';
    const ProfitIcon = projectedMetrics?.isProfit ? TrendingUp : TrendingDown;

    if (holdings.length === 0) {
        return (
            <Modal 
                isOpen={isOpen} 
                onClose={onClose} 
                title="What-If Sell Calculator"
                size="lg"
            >
                <div className="text-center py-8">
                    <Calculator className="h-12 w-12 text-gray-400 mx-auto mb-4" />
                    <p className="text-gray-600 dark:text-gray-400">
                        No current holdings available to simulate selling.
                    </p>
                </div>
            </Modal>
        );
    }

    return (
        <Modal 
            isOpen={isOpen} 
            onClose={onClose} 
            title="What-If Sell Calculator"
            size="xl"
        >
            <div className="space-y-6">
                {/* Description */}
                <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                    <p className="text-sm text-gray-700 dark:text-gray-300">
                        <strong>Sell Scenario Calculator:</strong> Project your realized profit/loss if you sell shares at a specified price. 
                        Includes estimated transaction charges using DSE rates.
                    </p>
                </div>

                {/* Stock Selection */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Select Stock
                        </label>
                        <select
                            value={selectedTicker?.ticker_id || ''}
                            onChange={(e) => handleTickerChange(Number(e.target.value))}
                            className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white text-sm"
                        >
                            {holdings.map((holding) => (
                                <option key={holding.ticker_id} value={holding.ticker_id}>
                                    {holding.ticker_symbol} - {holding.company_name}
                                </option>
                            ))}
                        </select>
                    </div>

                    {selectedTicker && (
                        <div className="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-3">
                            <p className="text-xs text-gray-500 dark:text-gray-400 mb-1">Current Position</p>
                            <div className="flex justify-between items-center">
                                <div>
                                    <p className="text-sm font-semibold text-gray-900 dark:text-white">
                                        {selectedTicker.total_shares.toLocaleString()} shares
                                    </p>
                                    <p className="text-xs text-gray-600 dark:text-gray-400">
                                        Avg: {formatCurrency(selectedTicker.average_price)}
                                    </p>
                                </div>
                                <div className="text-right">
                                    <p className="text-sm font-semibold text-gray-900 dark:text-white">
                                        {formatCurrency(selectedTicker.current_value)}
                                    </p>
                                    <p className={`text-xs font-medium ${selectedTicker.profit_loss >= 0 ? 'text-green-600' : 'text-red-600'}`}>
                                        {formatPercentage(selectedTicker.profit_loss_percentage)}
                                    </p>
                                </div>
                            </div>
                        </div>
                    )}
                </div>

                {/* Cost Basis Method Toggle */}
                <div className="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <div className="flex items-center gap-2">
                        <Layers className="h-4 w-4 text-gray-500" />
                        <span className="text-sm font-medium text-gray-700 dark:text-gray-300">Cost Basis Method</span>
                    </div>
                    <div className="flex items-center gap-3">
                        <label className="flex items-center gap-2 cursor-pointer">
                            <input
                                type="radio"
                                name="costBasisMethod"
                                value="average"
                                checked={costBasisMethod === 'average'}
                                onChange={() => setCostBasisMethod('average')}
                                className="text-blue-600 focus:ring-blue-500"
                            />
                            <span className="text-sm text-gray-700 dark:text-gray-300">Average Cost</span>
                        </label>
                        <label className="flex items-center gap-2 cursor-pointer">
                            <input
                                type="radio"
                                name="costBasisMethod"
                                value="fifo"
                                checked={costBasisMethod === 'fifo'}
                                onChange={() => setCostBasisMethod('fifo')}
                                className="text-blue-600 focus:ring-blue-500"
                            />
                            <span className="text-sm text-gray-700 dark:text-gray-300">FIFO</span>
                            {isLoadingFifo && <Loader2 className="h-4 w-4 animate-spin text-blue-500" />}
                        </label>
                    </div>
                </div>

                {/* FIFO Error Message */}
                {fifoError && costBasisMethod === 'fifo' && (
                    <div className="p-3 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg">
                        <p className="text-sm text-red-600 dark:text-red-400">{fifoError}</p>
                    </div>
                )}

                {/* Input Section */}
                {selectedTicker && (
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Shares to Sell
                                <span className="text-xs text-gray-500 dark:text-gray-400 block">
                                    Max: {selectedTicker.total_shares.toLocaleString()}
                                </span>
                            </label>
                            <div className="flex gap-2">
                                <input
                                    type="number"
                                    min="0"
                                    max={selectedTicker.total_shares}
                                    step="1"
                                    value={sharesToSell || ''}
                                    onChange={(e) => setSharesToSell(Math.min(parseInt(e.target.value) || 0, selectedTicker.total_shares))}
                                    className="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white text-sm"
                                    placeholder="Enter shares"
                                    disabled={isLoadingFifo}
                                />
                                <button
                                    onClick={handleSellAll}
                                    disabled={isLoadingFifo}
                                    className="px-3 py-2 text-xs font-medium text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/30 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors disabled:opacity-50"
                                >
                                    Sell All
                                </button>
                            </div>
                        </div>

                        <div>
                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Sell Price per Share
                                <span className="text-xs text-gray-500 dark:text-gray-400 block">
                                    Current: {formatCurrency(selectedTicker.current_price)}
                                </span>
                            </label>
                            <input
                                type="number"
                                min="0"
                                step="0.01"
                                value={sellPrice || ''}
                                onChange={(e) => setSellPrice(parseFloat(e.target.value) || 0)}
                                className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white text-sm"
                                placeholder="Enter sell price"
                                disabled={isLoadingFifo}
                            />
                        </div>
                    </div>
                )}

                {/* Transaction Summary */}
                {projectedMetrics && (
                    <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                        <h4 className="text-sm font-medium text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                            <ArrowRightLeft className="h-4 w-4" />
                            Transaction Summary
                        </h4>
                        <div className="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                            <div>
                                <span className="text-gray-600 dark:text-gray-400 block text-xs">Shares</span>
                                <span className="font-medium text-gray-900 dark:text-white">
                                    {projectedMetrics.sharesToSell.toLocaleString()}
                                </span>
                            </div>
                            <div>
                                <span className="text-gray-600 dark:text-gray-400 block text-xs">Sell Price</span>
                                <span className="font-medium text-gray-900 dark:text-white">
                                    {formatCurrency(projectedMetrics.sellPrice)}
                                </span>
                            </div>
                            <div>
                                <span className="text-gray-600 dark:text-gray-400 block text-xs">Gross Proceeds</span>
                                <span className="font-medium text-gray-900 dark:text-white">
                                    {formatCurrency(projectedMetrics.grossProceeds)}
                                </span>
                            </div>
                            <div>
                                <span className="text-gray-600 dark:text-gray-400 block text-xs">Sell Charges</span>
                                <span className="font-medium text-orange-600 dark:text-orange-400">
                                    -{formatCurrency(projectedMetrics.sellCharges)}
                                </span>
                            </div>
                        </div>
                        <div className="mt-3 pt-3 border-t border-gray-200 dark:border-gray-600 flex justify-between items-center">
                            <span className="font-medium text-gray-900 dark:text-white">Net Proceeds</span>
                            <span className="font-bold text-gray-900 dark:text-white text-lg">
                                {formatCurrency(projectedMetrics.netProceeds)}
                            </span>
                        </div>
                    </div>
                )}

                {/* Projected Realized P/L */}
                {projectedMetrics && !isLoadingFifo && (
                    <div className="space-y-4">
                        <h4 className="text-sm font-medium text-gray-900 dark:text-white">
                            Projected Realized Profit/Loss
                            <span className="text-xs text-blue-600 dark:text-blue-400 block">
                                Selling {projectedMetrics.sharesToSell.toLocaleString()} shares of {selectedTicker?.ticker_symbol} at {formatCurrency(projectedMetrics.sellPrice)}
                                <span className="ml-2 px-2 py-0.5 bg-blue-100 dark:bg-blue-900/30 rounded text-blue-700 dark:text-blue-300">
                                    {projectedMetrics.method === 'fifo' ? 'FIFO' : 'Avg Cost'}
                                </span>
                            </span>
                        </h4>

                        <div className="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            {/* Cost Basis */}
                            <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <p className="text-xs font-medium text-gray-600 dark:text-gray-400">Cost Basis</p>
                                        <p className="text-sm font-bold text-gray-900 dark:text-white mt-1">
                                            {formatCurrency(projectedMetrics.costBasis)}
                                        </p>
                                        <p className="text-xs text-gray-500 dark:text-gray-400">
                                            + {formatCurrency(projectedMetrics.buyChargesAllocated)} charges
                                        </p>
                                    </div>
                                    <DollarSign className="h-4 w-4 text-gray-500" />
                                </div>
                            </div>

                            {/* Net Proceeds */}
                            <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <p className="text-xs font-medium text-gray-600 dark:text-gray-400">Net Proceeds</p>
                                        <p className="text-sm font-bold text-gray-900 dark:text-white mt-1">
                                            {formatCurrency(projectedMetrics.netProceeds)}
                                        </p>
                                        <p className="text-xs text-gray-500 dark:text-gray-400">
                                            After sell charges
                                        </p>
                                    </div>
                                    <Target className="h-4 w-4 text-blue-500" />
                                </div>
                            </div>

                            {/* Realized P/L */}
                            <div className={`${profitBg} rounded-lg p-3`}>
                                <div className="flex items-center justify-between">
                                    <div>
                                        <p className="text-xs font-medium text-gray-600 dark:text-gray-400">Realized P/L</p>
                                        <p className={`text-lg font-bold mt-1 ${profitColor}`}>
                                            {formatCurrency(projectedMetrics.realizedProfitLoss)}
                                        </p>
                                        <p className={`text-xs font-medium ${profitColor}`}>
                                            {formatPercentage(projectedMetrics.realizedProfitLossPercentage)}
                                        </p>
                                    </div>
                                    <ProfitIcon className={`h-5 w-5 ${profitColor}`} />
                                </div>
                            </div>

                            {/* Remaining Position */}
                            <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <p className="text-xs font-medium text-gray-600 dark:text-gray-400">Remaining</p>
                                        <p className="text-sm font-bold text-gray-900 dark:text-white mt-1">
                                            {projectedMetrics.remainingShares.toLocaleString()} shares
                                        </p>
                                        <p className="text-xs text-gray-500 dark:text-gray-400">
                                            {formatCurrency(projectedMetrics.remainingInvestment)}
                                        </p>
                                    </div>
                                    <BarChart3 className="h-4 w-4 text-purple-500" />
                                </div>
                            </div>
                        </div>

                        {/* Detailed Breakdown Table */}
                        <div className="overflow-x-auto">
                            <table className="w-full text-xs sm:text-sm">
                                <thead>
                                    <tr className="border-b border-gray-200 dark:border-gray-600">
                                        <th className="text-left py-2 text-gray-600 dark:text-gray-400 font-medium">Component</th>
                                        <th className="text-right py-2 text-gray-600 dark:text-gray-400 font-medium">Amount</th>
                                        <th className="text-right py-2 text-gray-600 dark:text-gray-400 font-medium">Notes</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200 dark:divide-gray-600">
                                    <tr>
                                        <td className="py-2 text-gray-900 dark:text-white">Gross Proceeds</td>
                                        <td className="py-2 text-right text-gray-900 dark:text-white">
                                            {formatCurrency(projectedMetrics.grossProceeds)}
                                        </td>
                                        <td className="py-2 text-right text-gray-500 dark:text-gray-400 text-xs">
                                            {projectedMetrics.sharesToSell} × {formatCurrency(projectedMetrics.sellPrice)}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="py-2 text-gray-900 dark:text-white">Sell Charges</td>
                                        <td className="py-2 text-right text-orange-600 dark:text-orange-400">
                                            -{formatCurrency(projectedMetrics.sellCharges)}
                                        </td>
                                        <td className="py-2 text-right text-gray-500 dark:text-gray-400 text-xs">
                                            DSE rates
                                        </td>
                                    </tr>
                                    <tr className="bg-gray-50 dark:bg-gray-700/50">
                                        <td className="py-2 text-gray-900 dark:text-white font-medium">Net Proceeds</td>
                                        <td className="py-2 text-right text-gray-900 dark:text-white font-medium">
                                            {formatCurrency(projectedMetrics.netProceeds)}
                                        </td>
                                        <td className="py-2 text-right text-gray-500 dark:text-gray-400 text-xs">
                                            What you receive
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="py-2 text-gray-900 dark:text-white">Cost Basis</td>
                                        <td className="py-2 text-right text-gray-900 dark:text-white">
                                            {formatCurrency(projectedMetrics.costBasis)}
                                        </td>
                                        <td className="py-2 text-right text-gray-500 dark:text-gray-400 text-xs">
                                            {projectedMetrics.method === 'fifo' ? 'FIFO method' : 'Avg cost method'}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td className="py-2 text-gray-900 dark:text-white">
                                            Buy Charges {projectedMetrics.method === 'average' ? '(Est.)' : ''}
                                        </td>
                                        <td className="py-2 text-right text-orange-600 dark:text-orange-400">
                                            {formatCurrency(projectedMetrics.buyChargesAllocated)}
                                        </td>
                                        <td className="py-2 text-right text-gray-500 dark:text-gray-400 text-xs">
                                            {projectedMetrics.method === 'fifo' ? 'From buy lots' : '~2.5% estimated'}
                                        </td>
                                    </tr>
                                    <tr className={`${profitBg}`}>
                                        <td className="py-2 text-gray-900 dark:text-white font-bold">Realized P/L</td>
                                        <td className={`py-2 text-right font-bold ${profitColor}`}>
                                            {formatCurrency(projectedMetrics.realizedProfitLoss)}
                                        </td>
                                        <td className={`py-2 text-right font-medium ${profitColor}`}>
                                            {formatPercentage(projectedMetrics.realizedProfitLossPercentage)}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {/* Price Comparison */}
                {selectedTicker && projectedMetrics && (
                    <div className="grid grid-cols-3 gap-4 text-center">
                        <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                            <p className="text-xs text-gray-500 dark:text-gray-400">Avg Buy Price</p>
                            <p className="text-sm font-semibold text-gray-900 dark:text-white">
                                {formatCurrency(selectedTicker.average_price)}
                            </p>
                        </div>
                        <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                            <p className="text-xs text-gray-500 dark:text-gray-400">Current Price</p>
                            <p className="text-sm font-semibold text-gray-900 dark:text-white">
                                {formatCurrency(selectedTicker.current_price)}
                            </p>
                        </div>
                        <div className={`${sellPrice >= selectedTicker.average_price ? 'bg-green-50 dark:bg-green-900/20' : 'bg-red-50 dark:bg-red-900/20'} rounded-lg p-3`}>
                            <p className="text-xs text-gray-500 dark:text-gray-400">Your Sell Price</p>
                            <p className={`text-sm font-semibold ${sellPrice >= selectedTicker.average_price ? 'text-green-600' : 'text-red-600'}`}>
                                {formatCurrency(sellPrice)}
                            </p>
                        </div>
                    </div>
                )}

                {/* FIFO Lots Used */}
                {projectedMetrics?.method === 'fifo' && projectedMetrics.lotsUsed && projectedMetrics.lotsUsed.length > 0 && (
                    <div className="space-y-2">
                        <h4 className="text-sm font-medium text-gray-900 dark:text-white flex items-center gap-2">
                            <Layers className="h-4 w-4" />
                            Buy Lots Used (FIFO Order)
                        </h4>
                        <div className="overflow-x-auto">
                            <table className="w-full text-xs">
                                <thead>
                                    <tr className="border-b border-gray-200 dark:border-gray-600">
                                        <th className="text-left py-2 text-gray-600 dark:text-gray-400 font-medium">Date</th>
                                        <th className="text-right py-2 text-gray-600 dark:text-gray-400 font-medium">Shares</th>
                                        <th className="text-right py-2 text-gray-600 dark:text-gray-400 font-medium">Buy Price</th>
                                        <th className="text-right py-2 text-gray-600 dark:text-gray-400 font-medium">Cost Basis</th>
                                        <th className="text-right py-2 text-gray-600 dark:text-gray-400 font-medium">Charges</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200 dark:divide-gray-600">
                                    {projectedMetrics.lotsUsed.map((lot, index) => (
                                        <tr key={index}>
                                            <td className="py-2 text-gray-900 dark:text-white">
                                                {new Date(lot.date).toLocaleDateString()}
                                            </td>
                                            <td className="py-2 text-right text-gray-900 dark:text-white">
                                                {lot.shares_used.toLocaleString()}
                                            </td>
                                            <td className="py-2 text-right text-gray-900 dark:text-white">
                                                {formatCurrency(lot.price_per_share)}
                                            </td>
                                            <td className="py-2 text-right text-gray-900 dark:text-white">
                                                {formatCurrency(lot.cost_basis)}
                                            </td>
                                            <td className="py-2 text-right text-orange-600 dark:text-orange-400">
                                                {formatCurrency(lot.charges_allocated)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {/* Help Text */}
                <div className="p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                    <p className="text-xs text-blue-800 dark:text-blue-300">
                        <strong>Note:</strong> {costBasisMethod === 'fifo' 
                            ? 'FIFO (First-In-First-Out) uses actual buy transaction data to calculate cost basis. Oldest shares are sold first.'
                            : 'Average Cost method estimates cost basis using your average purchase price. Buy charges are estimated at ~2.5%.'}
                        {' '}Sell charges use actual DSE rates. Use for planning purposes only.
                    </p>
                </div>
            </div>
        </Modal>
    );
}
