import React from 'react';
import { ChargeBreakdown as ChargeBreakdownType, formatCurrency } from '@/lib/chargeCalculator';

interface ChargeBreakdownProps {
    breakdown: ChargeBreakdownType;
    className?: string;
}

export default function ChargeBreakdown({ breakdown, className = '' }: ChargeBreakdownProps) {
    if (breakdown.total === 0) {
        return null;
    }

    return (
        <div className={`bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-gray-800 dark:to-gray-900 border border-blue-200 dark:border-gray-600 rounded-lg p-4 shadow-sm ${className}`}>
            <h3 className="text-lg font-semibold text-gray-900 dark:text-white mb-4 text-center border-b border-gray-200 dark:border-gray-600 pb-2">
                📋 Transaction Charges
            </h3>
            
            {/* Transaction Summary */}
            <div className="mb-4 space-y-2">
                <div className="flex justify-between items-center">
                    <span className="font-medium text-gray-700 dark:text-gray-300">Total Consideration</span>
                    <span className="font-bold text-gray-900 dark:text-white">{formatCurrency(breakdown.grossAmount)}</span>
                </div>
            </div>

            {/* Brokerage Commission Breakdown */}
            <div className="border border-gray-200 dark:border-gray-600 rounded-md overflow-hidden mb-4">
                <div className="bg-gray-100 dark:bg-gray-700 px-3 py-2">
                    <div className="grid grid-cols-3 gap-4 text-sm font-medium text-gray-700 dark:text-gray-300">
                        <span>Fee/Charge</span>
                        <span className="text-center">Fee Rate</span>
                        <span className="text-right">TZS</span>
                    </div>
                </div>
                
                <div className="divide-y divide-gray-200 dark:divide-gray-600">
                    {/* First Tier Brokerage */}
                    {breakdown.brokerageBreakdown.firstTier.amount > 0 && (
                        <div className="px-3 py-2 grid grid-cols-3 gap-4 text-sm">
                            <span className="text-gray-700 dark:text-gray-300">
                                Brokerage Commission on the first Tzs10mln.
                            </span>
                            <span className="text-center text-gray-600 dark:text-gray-400">
                                {breakdown.brokerageBreakdown.firstTier.rate}%
                            </span>
                            <span className="text-right font-medium text-gray-900 dark:text-white">
                                {formatCurrency(breakdown.brokerageBreakdown.firstTier.commission).replace('TZS', '').trim()}
                            </span>
                        </div>
                    )}
                    
                    {/* Second Tier Brokerage */}
                    {breakdown.brokerageBreakdown.secondTier.amount > 0 && (
                        <div className="px-3 py-2 grid grid-cols-3 gap-4 text-sm">
                            <span className="text-gray-700 dark:text-gray-300">
                                Brokerage Commission on the next Tzs40mln.
                            </span>
                            <span className="text-center text-gray-600 dark:text-gray-400">
                                {breakdown.brokerageBreakdown.secondTier.rate}%
                            </span>
                            <span className="text-right font-medium text-gray-900 dark:text-white">
                                {formatCurrency(breakdown.brokerageBreakdown.secondTier.commission).replace('TZS', '').trim()}
                            </span>
                        </div>
                    )}
                    
                    {/* Third Tier Brokerage */}
                    {breakdown.brokerageBreakdown.thirdTier.amount > 0 && (
                        <div className="px-3 py-2 grid grid-cols-3 gap-4 text-sm">
                            <span className="text-gray-700 dark:text-gray-300">
                                Brokerage Commission on over 50mln
                            </span>
                            <span className="text-center text-gray-600 dark:text-gray-400">
                                {breakdown.brokerageBreakdown.thirdTier.rate}%
                            </span>
                            <span className="text-right font-medium text-gray-900 dark:text-white">
                                {formatCurrency(breakdown.brokerageBreakdown.thirdTier.commission).replace('TZS', '').trim()}
                            </span>
                        </div>
                    )}
                    
                    {/* VAT on Gross Brokerage */}
                    <div className="px-3 py-2 grid grid-cols-3 gap-4 text-sm">
                        <span className="text-gray-700 dark:text-gray-300">VAT (18%) on Gross Brokerage</span>
                        <span className="text-center text-gray-600 dark:text-gray-400">18.00%</span>
                        <span className="text-right font-medium text-gray-900 dark:text-white">
                            {formatCurrency(breakdown.vat).replace('TZS', '').trim()}
                        </span>
                    </div>
                    
                    {/* DSE Transaction Levy */}
                    <div className="px-3 py-2 grid grid-cols-3 gap-4 text-sm">
                        <span className="text-gray-700 dark:text-gray-300">DSE Transaction Levy</span>
                        <span className="text-center text-gray-600 dark:text-gray-400">0.17%</span>
                        <span className="text-right font-medium text-gray-900 dark:text-white">
                            {formatCurrency(breakdown.dseLevy).replace('TZS', '').trim()}
                        </span>
                    </div>
                    
                    {/* CSD&R Transaction Levy */}
                    <div className="px-3 py-2 grid grid-cols-3 gap-4 text-sm">
                        <span className="text-gray-700 dark:text-gray-300">CSD&R Transaction Levy (VAT INCL)</span>
                        <span className="text-center text-gray-600 dark:text-gray-400">0.07%</span>
                        <span className="text-right font-medium text-gray-900 dark:text-white">
                            {formatCurrency(breakdown.csdrLevy).replace('TZS', '').trim()}
                        </span>
                    </div>
                    
                    {/* Fidelity Fund Levy */}
                    <div className="px-3 py-2 grid grid-cols-3 gap-4 text-sm">
                        <span className="text-gray-700 dark:text-gray-300">Fidelity Fund Levy</span>
                        <span className="text-center text-gray-600 dark:text-gray-400">0.02%</span>
                        <span className="text-right font-medium text-gray-900 dark:text-white">
                            {formatCurrency(breakdown.fidelityLevy).replace('TZS', '').trim()}
                        </span>
                    </div>
                    
                    {/* CMSA Levy */}
                    <div className="px-3 py-2 grid grid-cols-3 gap-4 text-sm">
                        <span className="text-gray-700 dark:text-gray-300">CMSA Levy</span>
                        <span className="text-center text-gray-600 dark:text-gray-400">0.14%</span>
                        <span className="text-right font-medium text-gray-900 dark:text-white">
                            {formatCurrency(breakdown.cmsaLevy).replace('TZS', '').trim()}
                        </span>
                    </div>
                </div>
                
                {/* Total Cost */}
                <div className="bg-gray-100 dark:bg-gray-700 px-3 py-3 border-t-2 border-gray-300 dark:border-gray-500">
                    <div className="flex justify-between items-center">
                        <span className="font-bold text-gray-900 dark:text-white">Total Cost</span>
                        <span className="font-bold text-lg text-gray-900 dark:text-white">
                            {formatCurrency(breakdown.total).replace('TZS', '').trim()}
                        </span>
                    </div>
                </div>
                
                {/* Total Amount Payable */}
                <div className="bg-yellow-100 dark:bg-yellow-900 px-3 py-3 border-t border-gray-300 dark:border-gray-500">
                    <div className="flex justify-between items-center">
                        <span className="font-bold text-gray-900 dark:text-white">Total Amount Payable</span>
                        <span className="font-bold text-xl text-gray-900 dark:text-white bg-yellow-200 dark:bg-yellow-800 px-2 py-1 rounded">
                            {formatCurrency(breakdown.grossAmount + breakdown.total).replace('TZS', '').trim()}
                        </span>
                    </div>
                </div>
            </div>
            
            {/* Summary Note */}
            <div className="text-xs text-gray-500 dark:text-gray-400 text-center">
                This breakdown matches the DSE contract note structure
            </div>
        </div>
    );
}
