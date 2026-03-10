import React, { useState } from 'react';
import { ChevronDown, ChevronRight, Calendar, DollarSign, TrendingUp, TrendingDown } from 'lucide-react';
import { formatCurrency, formatPercentage } from '@/lib/formatters';

interface BuyTransactionUsed {
  transaction_id: number;
  date: string;
  shares_used: number;
  cost_basis: number;
}

interface TaxLotBreakdownProps {
  transaction: {
    id: number;
    ticker: {
      symbol: string;
      company_name: string;
    };
    transaction_date: string;
    shares: number;
    price_per_share: number;
    total_amount: number;
    realized_profit_loss: number;
    realized_profit_loss_percentage: number;
    cost_basis: number;
    buy_transactions_used: BuyTransactionUsed[];
  };
}

export default function TaxLotBreakdown({ transaction }: TaxLotBreakdownProps) {
  const [isExpanded, setIsExpanded] = useState(false);

  const isProfit = transaction.realized_profit_loss >= 0;

  return (
    <div className="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
      {/* Header - Always Visible */}
      <button
        onClick={() => setIsExpanded(!isExpanded)}
        className="w-full px-4 py-3 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
      >
        <div className="flex items-center gap-3">
          {isExpanded ? (
            <ChevronDown className="h-4 w-4 text-gray-400" />
          ) : (
            <ChevronRight className="h-4 w-4 text-gray-400" />
          )}
          <div className="text-left">
            <div className="font-medium text-gray-900 dark:text-white">
              {transaction.ticker.symbol} - {transaction.shares.toLocaleString()} shares sold
            </div>
            <div className="text-sm text-gray-500 dark:text-gray-400">
              {new Date(transaction.transaction_date).toLocaleDateString()}
            </div>
          </div>
        </div>
        
        <div className="text-right">
          <div className={`font-semibold ${isProfit ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'}`}>
            {formatCurrency(transaction.realized_profit_loss)}
          </div>
          <div className={`text-sm ${isProfit ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'}`}>
            {formatPercentage(transaction.realized_profit_loss_percentage)}
          </div>
        </div>
      </button>

      {/* Expanded Content */}
      {isExpanded && (
        <div className="border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50">
          {/* Summary Section */}
          <div className="px-4 py-3 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div className="flex items-center gap-2">
              <DollarSign className="h-4 w-4 text-blue-500" />
              <div>
                <div className="text-sm text-gray-500 dark:text-gray-400">Sell Proceeds</div>
                <div className="font-medium text-gray-900 dark:text-white">
                  {formatCurrency(transaction.total_amount)}
                </div>
              </div>
            </div>
            
            <div className="flex items-center gap-2">
              <Calendar className="h-4 w-4 text-orange-500" />
              <div>
                <div className="text-sm text-gray-500 dark:text-gray-400">Cost Basis</div>
                <div className="font-medium text-gray-900 dark:text-white">
                  {formatCurrency(transaction.cost_basis)}
                </div>
              </div>
            </div>
            
            <div className="flex items-center gap-2">
              {isProfit ? (
                <TrendingUp className="h-4 w-4 text-green-500" />
              ) : (
                <TrendingDown className="h-4 w-4 text-red-500" />
              )}
              <div>
                <div className="text-sm text-gray-500 dark:text-gray-400">Realized P/L</div>
                <div className={`font-medium ${isProfit ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'}`}>
                  {formatCurrency(transaction.realized_profit_loss)}
                </div>
              </div>
            </div>
          </div>

          {/* Tax Lots Used */}
          <div className="px-4 pb-4">
            <h4 className="text-sm font-medium text-gray-900 dark:text-white mb-3">
              Tax Lots Used (FIFO Method)
            </h4>
            <div className="space-y-2">
              {transaction.buy_transactions_used.map((lot, index) => {
                const costPerShare = lot.cost_basis / lot.shares_used;
                const gainLoss = (transaction.price_per_share - costPerShare) * lot.shares_used;
                const isLotProfit = gainLoss >= 0;
                
                return (
                  <div
                    key={`${lot.transaction_id}-${index}`}
                    className="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded p-3"
                  >
                    <div className="flex justify-between items-start">
                      <div>
                        <div className="text-sm font-medium text-gray-900 dark:text-white">
                          {lot.shares_used.toLocaleString()} shares from {new Date(lot.date).toLocaleDateString()}
                        </div>
                        <div className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                          Cost: {formatCurrency(costPerShare)}/share • Total: {formatCurrency(lot.cost_basis)}
                        </div>
                      </div>
                      <div className="text-right">
                        <div className={`text-sm font-medium ${isLotProfit ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'}`}>
                          {formatCurrency(gainLoss)}
                        </div>
                        <div className="text-xs text-gray-500 dark:text-gray-400">
                          {formatPercentage((gainLoss / lot.cost_basis) * 100)}
                        </div>
                      </div>
                    </div>
                  </div>
                );
              })}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
