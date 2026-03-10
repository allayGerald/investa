import React, { useState, useEffect } from 'react';
import { Calculator, TrendingUp, TrendingDown, DollarSign, Target, BarChart3, Activity, ShoppingCart, Zap } from 'lucide-react';
import { formatCurrency, formatPercentage } from '@/lib/chargeCalculator';
import Modal from './Modal';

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
    is_profitable: boolean;
}

interface WhatIfBuyCalculatorProps {
    currentPosition: StockPosition;
    currentPerformance: StockPerformance;
    currentPrice: number;
    symbol: string;
    isOpen: boolean;
    onClose: () => void;
}

interface ProjectedMetrics {
    totalShares: number;
    averageCostPerShare: number;
    averageCostPerShareWithCharges: number;
    totalInvestment: number;
    currentMarketValue: number;
    profitLoss: number;
    profitLossPercentage: number;
    isProfit: boolean;
    additionalInvestment: number;
}

type CalculatorMode = 'price-change' | 'buy-shares' | 'price-and-buy';

export default function WhatIfBuyCalculator({ 
    currentPosition, 
    currentPerformance, 
    currentPrice, 
    symbol,
    isOpen,
    onClose
}: WhatIfBuyCalculatorProps) {
    const [mode, setMode] = useState<CalculatorMode>('price-change');
    const [additionalShares, setAdditionalShares] = useState<number>(0);
    const [buyPrice, setBuyPrice] = useState<number>(currentPrice);
    const [whatIfCurrentPrice, setWhatIfCurrentPrice] = useState<number>(currentPrice);
    const [estimatedCharges, setEstimatedCharges] = useState<number>(0);
    const [projectedMetrics, setProjectedMetrics] = useState<ProjectedMetrics | null>(null);

    // Calculate estimated charges based on transaction value (2.5% total charges)
    const calculateEstimatedCharges = (shares: number, price: number): number => {
        const transactionValue = shares * price;
        return transactionValue * 0.025; // 2.5% total charges
    };

    // Calculate projected metrics based on mode
    const calculateProjectedMetrics = (): ProjectedMetrics => {
        let totalShares = currentPosition.total_shares;
        let totalInvestment = currentPosition.cost_basis_remaining.raw;
        let additionalInvestment = 0;
        let currentMarketValue = 0;
        let averageCostPerShare = 0;
        let averageCostPerShareWithCharges = 0;

        if (mode === 'price-change') {
            // Use Case 1: Only price changes, no new shares
            totalShares = currentPosition.total_shares;
            totalInvestment = currentPosition.cost_basis_remaining.raw;
            currentMarketValue = totalShares * whatIfCurrentPrice;
            averageCostPerShare = currentPosition.average_cost_per_share.raw;
            averageCostPerShareWithCharges = currentPosition.average_cost_per_share_with_charges.raw;
            additionalInvestment = 0;
        } else if (mode === 'buy-shares') {
            // Use Case 2: Buy shares at current market price
            additionalInvestment = (additionalShares * currentPrice) + estimatedCharges;
            totalShares = currentPosition.total_shares + additionalShares;
            totalInvestment = currentPosition.cost_basis_remaining.raw + additionalInvestment;
            currentMarketValue = totalShares * currentPrice;
            averageCostPerShare = totalInvestment / totalShares;
            averageCostPerShareWithCharges = totalInvestment / totalShares; // Same as averageCostPerShare since we include charges in totalInvestment
        } else if (mode === 'price-and-buy') {
            // Use Case 3: Price changes AND buy shares at new price
            additionalInvestment = (additionalShares * whatIfCurrentPrice) + estimatedCharges;
            totalShares = currentPosition.total_shares + additionalShares;
            totalInvestment = currentPosition.cost_basis_remaining.raw + additionalInvestment;
            currentMarketValue = totalShares * whatIfCurrentPrice;
            averageCostPerShare = totalInvestment / totalShares;
            averageCostPerShareWithCharges = totalInvestment / totalShares; // Same as averageCostPerShare since we include charges in totalInvestment
        }
        
        // Profit/Loss calculations
        const profitLoss = currentMarketValue - totalInvestment;
        const profitLossPercentage = totalInvestment > 0 ? (profitLoss / totalInvestment) * 100 : 0;
        const isProfit = profitLoss >= 0;

        return {
            totalShares,
            averageCostPerShare,
            averageCostPerShareWithCharges,
            totalInvestment,
            currentMarketValue,
            profitLoss,
            profitLossPercentage,
            isProfit,
            additionalInvestment
        };
    };

    // Update calculations when inputs change
    useEffect(() => {
        const shouldCalculate = 
            mode === 'price-change' && whatIfCurrentPrice !== currentPrice ||
            mode === 'buy-shares' && additionalShares > 0 ||
            mode === 'price-and-buy' && (additionalShares > 0 || whatIfCurrentPrice !== currentPrice);

        if (shouldCalculate) {
            const price = mode === 'buy-shares' ? currentPrice : whatIfCurrentPrice;
            const charges = calculateEstimatedCharges(additionalShares, price);
            setEstimatedCharges(charges);
            setProjectedMetrics(calculateProjectedMetrics());
        } else {
            setEstimatedCharges(0);
            setProjectedMetrics(null);
        }
    }, [mode, additionalShares, buyPrice, whatIfCurrentPrice, currentPosition, currentPrice]);

    const profitColor = projectedMetrics?.isProfit ? 'text-green-600' : 'text-red-600';
    const profitBg = projectedMetrics?.isProfit ? 'bg-green-50 dark:bg-green-900/20' : 'bg-red-50 dark:bg-red-900/20';
    const profitIcon = projectedMetrics?.isProfit ? TrendingUp : TrendingDown;

    return (
        <Modal 
            isOpen={isOpen} 
            onClose={onClose} 
            title={`What-If Buy Calculator - ${symbol}`}
            size="xl"
        >
            <div className="space-y-6">
                {/* Mode Selector */}
                <div className="border-b border-gray-200 dark:border-gray-700">
                    <nav className="-mb-px flex space-x-8">
                        <button
                            onClick={() => setMode('price-change')}
                            className={`py-2 px-1 border-b-2 font-medium text-sm flex items-center space-x-2 ${
                                mode === 'price-change'
                                    ? 'border-blue-500 text-blue-600 dark:text-blue-400'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'
                            }`}
                        >
                            <Activity className="h-4 w-4" />
                            <span>Price Change</span>
                        </button>
                        <button
                            onClick={() => setMode('buy-shares')}
                            className={`py-2 px-1 border-b-2 font-medium text-sm flex items-center space-x-2 ${
                                mode === 'buy-shares'
                                    ? 'border-blue-500 text-blue-600 dark:text-blue-400'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'
                            }`}
                        >
                            <ShoppingCart className="h-4 w-4" />
                            <span>Buy Shares</span>
                        </button>
                        <button
                            onClick={() => setMode('price-and-buy')}
                            className={`py-2 px-1 border-b-2 font-medium text-sm flex items-center space-x-2 ${
                                mode === 'price-and-buy'
                                    ? 'border-blue-500 text-blue-600 dark:text-blue-400'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'
                            }`}
                        >
                            <Zap className="h-4 w-4" />
                            <span>Price + Buy</span>
                        </button>
                    </nav>
                </div>

                {/* Mode Description */}
                <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                    {mode === 'price-change' && (
                        <p className="text-sm text-gray-700 dark:text-gray-300">
                            <strong>Price Change Scenario:</strong> See how your current portfolio would look if the stock price changes to a new level (no new shares purchased).
                        </p>
                    )}
                    {mode === 'buy-shares' && (
                        <p className="text-sm text-gray-700 dark:text-gray-300">
                            <strong>Buy Shares Scenario:</strong> See how your portfolio would look if you buy additional shares at the current market price.
                        </p>
                    )}
                    {mode === 'price-and-buy' && (
                        <p className="text-sm text-gray-700 dark:text-gray-300">
                            <strong>Combined Scenario:</strong> See how your portfolio would look if the price changes AND you buy additional shares at the new price.
                        </p>
                    )}
                </div>

                {/* Dynamic Input Section Based on Mode */}
                <div className="space-y-4">
                    {/* Price Change Input - Show for modes that need it */}
                    {(mode === 'price-change' || mode === 'price-and-buy') && (
                        <div>
                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                What-If Price per Share
                                <span className="text-xs text-gray-500 dark:text-gray-400 block">
                                    Current Market: {formatCurrency(currentPrice)}
                                </span>
                            </label>
                            <input
                                type="number"
                                min="0"
                                step="0.01"
                                value={whatIfCurrentPrice || ''}
                                onChange={(e) => setWhatIfCurrentPrice(parseFloat(e.target.value) || currentPrice)}
                                className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white text-sm sm:text-base"
                                placeholder="Enter new price"
                            />
                        </div>
                    )}

                    {/* Share Purchase Input - Show for modes that need it */}
                    {(mode === 'buy-shares' || mode === 'price-and-buy') && (
                        <div>
                            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Additional Shares to Buy
                            </label>
                            <input
                                type="number"
                                min="0"
                                step="1"
                                value={additionalShares || ''}
                                onChange={(e) => setAdditionalShares(parseInt(e.target.value) || 0)}
                                className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:text-white text-sm sm:text-base"
                                placeholder="Enter number of shares"
                            />
                        </div>
                    )}
                </div>

                {/* Transaction Summary - Only show for buy modes */}
                {(mode === 'buy-shares' || mode === 'price-and-buy') && additionalShares > 0 && (
                    <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                        <h4 className="text-sm font-medium text-gray-900 dark:text-white mb-3">Transaction Summary</h4>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-4 text-sm">
                            <div className="flex justify-between">
                                <span className="text-gray-600 dark:text-gray-400">Shares:</span>
                                <span className="font-medium text-gray-900 dark:text-white">{additionalShares.toLocaleString()}</span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-gray-600 dark:text-gray-400">Price/Share:</span>
                                <span className="font-medium text-gray-900 dark:text-white">
                                    {formatCurrency(mode === 'buy-shares' ? currentPrice : whatIfCurrentPrice)}
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-gray-600 dark:text-gray-400">Gross Amount:</span>
                                <span className="font-medium text-gray-900 dark:text-white">
                                    {formatCurrency(additionalShares * (mode === 'buy-shares' ? currentPrice : whatIfCurrentPrice))}
                                </span>
                            </div>
                            <div className="flex justify-between">
                                <span className="text-gray-600 dark:text-gray-400">Est. Charges:</span>
                                <span className="font-medium text-gray-900 dark:text-white">{formatCurrency(estimatedCharges)}</span>
                            </div>
                            <div className="flex justify-between col-span-1 sm:col-span-2 pt-2 border-t border-gray-200 dark:border-gray-600">
                                <span className="font-medium text-gray-900 dark:text-white">Total Investment:</span>
                                <span className="font-bold text-gray-900 dark:text-white">{formatCurrency(projectedMetrics?.additionalInvestment || 0)}</span>
                            </div>
                        </div>
                    </div>
                )}

                {/* Projected Metrics */}
                {projectedMetrics && (
                    <div className="space-y-4">
                        <div>
                            <h4 className="text-sm font-medium text-gray-900 dark:text-white mb-3">
                                Projected Portfolio Metrics
                                {mode === 'price-change' && whatIfCurrentPrice !== currentPrice && (
                                    <span className="text-xs text-blue-600 dark:text-blue-400 block">
                                        At {formatCurrency(whatIfCurrentPrice)} per share
                                    </span>
                                )}
                                {mode === 'buy-shares' && additionalShares > 0 && (
                                    <span className="text-xs text-blue-600 dark:text-blue-400 block">
                                        After buying {additionalShares.toLocaleString()} shares at market price
                                    </span>
                                )}
                                {mode === 'price-and-buy' && (
                                    <span className="text-xs text-blue-600 dark:text-blue-400 block">
                                        At {formatCurrency(whatIfCurrentPrice)} + {additionalShares.toLocaleString()} new shares
                                    </span>
                                )}
                            </h4>
                        </div>

                        <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                            {/* Total Shares */}
                            <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-3 sm:p-4">
                            <div className="flex items-center justify-between">
                                <div>
                                    <p className="text-xs font-medium text-gray-600 dark:text-gray-400">Total Shares</p>
                                    <p className="text-sm sm:text-lg font-bold text-gray-900 dark:text-white mt-1">
                                        {projectedMetrics.totalShares.toLocaleString()}
                                    </p>
                                    <p className="text-xs text-blue-600 dark:text-blue-400">
                                        +{additionalShares.toLocaleString()} shares
                                    </p>
                                </div>
                                <Target className="h-4 w-4 sm:h-5 sm:w-5 text-blue-600" />
                            </div>
                        </div>

                            {/* Current Value */}
                            <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-3 sm:p-4">
                            <div className="flex items-center justify-between">
                                <div>
                                    <p className="text-xs font-medium text-gray-600 dark:text-gray-400">Market Value</p>
                                    <p className="text-sm sm:text-lg font-bold text-gray-900 dark:text-white mt-1">
                                        {formatCurrency(projectedMetrics.currentMarketValue)}
                                    </p>
                                    <p className="text-xs text-blue-600 dark:text-blue-400">
                                        {whatIfCurrentPrice !== currentPrice ? (
                                            <>vs {formatCurrency(currentPosition.total_shares * currentPrice)} at market</>
                                        ) : (
                                            <>+{formatCurrency(projectedMetrics.currentMarketValue - currentPosition.current_market_value.raw)}</>
                                        )}
                                    </p>
                                </div>
                                <DollarSign className="h-4 w-4 sm:h-5 sm:w-5 text-green-600" />
                            </div>
                        </div>

                            {/* Profit/Loss */}
                            <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-3 sm:p-4">
                            <div className="flex items-center justify-between">
                                <div>
                                    <p className="text-xs font-medium text-gray-600 dark:text-gray-400">Unrealized P&L</p>
                                    <p className={`text-sm sm:text-lg font-bold mt-1 ${profitColor}`}>
                                        {formatCurrency(projectedMetrics.profitLoss)}
                                    </p>
                                    <p className={`text-xs ${profitColor}`}>
                                        {formatPercentage(projectedMetrics.profitLossPercentage)}
                                    </p>
                                </div>
                                {React.createElement(profitIcon, { className: `h-4 w-4 sm:h-5 sm:w-5 ${profitColor}` })}
                            </div>
                        </div>

                            {/* Average Cost */}
                            <div className="bg-gray-50 dark:bg-gray-700 rounded-lg p-3 sm:p-4">
                            <div className="flex items-center justify-between">
                                <div>
                                    <p className="text-xs font-medium text-gray-600 dark:text-gray-400">Avg Cost/Share</p>
                                    <p className="text-sm sm:text-base font-bold text-gray-900 dark:text-white mt-1">
                                        {formatCurrency(projectedMetrics.averageCostPerShareWithCharges)}
                                    </p>
                                    <p className="text-xs text-gray-600 dark:text-gray-400">
                                        Gross: {formatCurrency(projectedMetrics.averageCostPerShare)}
                                    </p>
                                    <p className={`text-xs ${projectedMetrics.averageCostPerShareWithCharges < currentPosition.average_cost_per_share_with_charges.raw ? 'text-red-600' : 'text-green-600'}`}>
                                        {projectedMetrics.averageCostPerShareWithCharges < currentPosition.average_cost_per_share_with_charges.raw ? '↓' : '↑'}
                                        {formatCurrency(Math.abs(projectedMetrics.averageCostPerShareWithCharges - currentPosition.average_cost_per_share_with_charges.raw))}
                                    </p>
                                </div>
                                <BarChart3 className="h-4 w-4 sm:h-5 sm:w-5 text-purple-600" />
                            </div>
                        </div>
                        </div>

                        {/* Comparison Table */}
                        <div className="overflow-x-auto">
                            <table className="w-full text-xs sm:text-sm">
                            <thead>
                                <tr className="border-b border-gray-200 dark:border-gray-600">
                                    <th className="text-left py-2 text-gray-600 dark:text-gray-400 font-medium">Metric</th>
                                    <th className="text-right py-2 text-gray-600 dark:text-gray-400 font-medium">Current</th>
                                    <th className="text-right py-2 text-gray-600 dark:text-gray-400 font-medium">Projected</th>
                                    <th className="text-right py-2 text-gray-600 dark:text-gray-400 font-medium">Change</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 dark:divide-gray-600">
                                <tr>
                                    <td className="py-2 text-gray-900 dark:text-white">Total Investment</td>
                                    <td className="py-2 text-right text-gray-900 dark:text-white">{currentPosition.cost_basis_remaining.formatted}</td>
                                    <td className="py-2 text-right text-gray-900 dark:text-white">{formatCurrency(projectedMetrics.totalInvestment)}</td>
                                    <td className="py-2 text-right text-blue-600 dark:text-blue-400">+{formatCurrency(projectedMetrics.additionalInvestment)}</td>
                                </tr>
                                <tr>
                                    <td className="py-2 text-gray-900 dark:text-white">Avg Cost/Share</td>
                                    <td className="py-2 text-right text-gray-900 dark:text-white">{currentPosition.average_cost_per_share_with_charges.formatted}</td>
                                    <td className="py-2 text-right text-gray-900 dark:text-white">{formatCurrency(projectedMetrics.averageCostPerShareWithCharges)}</td>
                                    <td className={`py-2 text-right ${projectedMetrics.averageCostPerShareWithCharges < currentPosition.average_cost_per_share_with_charges.raw ? 'text-green-600' : 'text-red-600'}`}>
                                        {projectedMetrics.averageCostPerShareWithCharges < currentPosition.average_cost_per_share_with_charges.raw ? '-' : '+'}
                                        {formatCurrency(Math.abs(projectedMetrics.averageCostPerShareWithCharges - currentPosition.average_cost_per_share_with_charges.raw))}
                                    </td>
                                </tr>
                                <tr>
                                    <td className="py-2 text-gray-900 dark:text-white">Unrealized P&L</td>
                                    <td className={`py-2 text-right ${currentPerformance.is_profitable ? 'text-green-600' : 'text-red-600'}`}>
                                        {currentPerformance.unrealized_profit_loss.formatted}
                                    </td>
                                    <td className={`py-2 text-right ${profitColor}`}>
                                        {formatCurrency(projectedMetrics.profitLoss)}
                                    </td>
                                    <td className={`py-2 text-right ${projectedMetrics.profitLoss - currentPerformance.unrealized_profit_loss.raw >= 0 ? 'text-green-600' : 'text-red-600'}`}>
                                        {projectedMetrics.profitLoss - currentPerformance.unrealized_profit_loss.raw >= 0 ? '+' : ''}
                                        {formatCurrency(projectedMetrics.profitLoss - currentPerformance.unrealized_profit_loss.raw)}
                                    </td>
                                </tr>
                            </tbody>
                            </table>
                        </div>
                    </div>
            )}

                {/* Help Text */}
                <div className="p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                    <p className="text-xs text-blue-800 dark:text-blue-300">
                        <strong>Note:</strong> This calculator shows projected portfolio metrics based on your inputs. 
                        Use "What-If Current Price" to see how your portfolio would look at different price levels (useful for downward trends). 
                        Charges are estimated at 2.5%. Use for planning purposes only.
                    </p>
                </div>
            </div>
        </Modal>
    );
}
