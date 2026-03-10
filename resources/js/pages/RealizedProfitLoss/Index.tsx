import React, { useState } from 'react';
import { Head } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { formatCurrency, formatPercentage } from '@/lib/formatters';
import { debounce } from 'lodash';
import { router } from '@inertiajs/react';
import { Search, Info, Calculator, TrendingDown } from 'lucide-react';
import { type BreadcrumbItem } from '@/types';
import WhatIfSellCalculator from '@/components/WhatIfSellCalculator';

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

interface RealizedProfitLossProps {
  realizedProfitLoss: {
    data: Array<{
      id: number;
      ticker_id: number;
      transaction_date: string;
      shares: number;
      price_per_share: number;
      total_amount: number;
      total_charges: number;
      buy_charges: number;
      sell_charges: number;
      realized_profit_loss: number;
      realized_profit_loss_percentage: number;
      cost_basis: number;
      ticker: {
        id: number;
        symbol: string;
        company_name: string;
        sector: string;
      };
    }>;
    meta: {
      current_page: number;
      total: number;
      last_page: number;
    };
  };
  summary: {
    total_realized_profit_loss: number;
    total_sell_proceeds: number;
    total_cost_basis: number;
    total_realized_profit_loss_percentage: number;
    total_sell_transactions: number;
    total_charges: number;
    total_buy_charges?: number;
    total_sell_charges?: number;
    by_ticker: Array<{
      ticker_id: number;
      symbol: string;
      company_name: string;
      sector: string;
      realized_profit_loss: number;
      realized_profit_loss_percentage: number;
      sell_proceeds: number;
      cost_basis: number;
      sell_transactions: number;
      shares_sold: number;
      total_charges: number;
    }>;
  };
  filters: {
    search?: string;
    sort_by?: string;
    sort_direction?: string;
    per_page?: number;
    page?: number;
  };
  currentHoldings: StockHolding[];
}

const breadcrumbs: BreadcrumbItem[] = [
  {
    title: 'Dashboard',
    href: '/dashboard',
  },
  {
    title: 'Realized Profit/Loss',
    href: '/realized-profit-loss',
  },
];

export default function RealizedProfitLoss({ realizedProfitLoss, summary, filters, currentHoldings }: RealizedProfitLossProps) {
  const [search, setSearch] = useState(filters.search || '');
  const [sortBy, setSortBy] = useState(filters.sort_by || 'transaction_date');
  const [sortDirection, setSortDirection] = useState(filters.sort_direction || 'desc');
  const [isCalculatorOpen, setIsCalculatorOpen] = useState(false);
  
  // Handle search with debounce
  const debouncedSearch = debounce((value: string) => {
    router.get('/realized-profit-loss', { 
      search: value, 
      sort_by: sortBy, 
      sort_direction: sortDirection,
      per_page: filters.per_page
    }, { 
      preserveState: true,
      replace: true 
    });
  }, 500);

  // Handle search input change
  const handleSearchChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const value = e.target.value;
    setSearch(value);
    debouncedSearch(value);
  };

  // Handle sorting
  const handleSort = (column: string) => {
    const newDirection = sortBy === column && sortDirection === 'asc' ? 'desc' : 'asc';
    setSortBy(column);
    setSortDirection(newDirection);
    
    router.get('/realized-profit-loss', { 
      search, 
      sort_by: column, 
      sort_direction: newDirection,
      per_page: filters.per_page,
      page: 1
    }, { 
      preserveState: true,
      replace: true 
    });
  };

  // Handle page change
  const handlePageChange = (page: number) => {
    router.get('/realized-profit-loss', { 
      search, 
      sort_by: sortBy, 
      sort_direction: sortDirection,
      per_page: filters.per_page,
      page
    }, { 
      preserveState: true,
      replace: true 
    });
  };

  // Handle per page change
  const handlePerPageChange = (perPage: number) => {
    router.get('/realized-profit-loss', { 
      search, 
      sort_by: sortBy, 
      sort_direction: sortDirection,
      per_page: perPage,
      page: 1
    }, { 
      preserveState: true,
      replace: true 
    });
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Realized Profit/Loss - Investa" />
      
      <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-6">
        {/* Header */}
        <div className="flex items-center justify-between">
          <div>
            <h1 className="text-3xl font-bold text-gray-900 dark:text-white">Realized Profit/Loss</h1>
            <p className="text-gray-600 dark:text-gray-400 mt-1">Track your realized gains and losses using FIFO method</p>
          </div>
          <button
            onClick={() => setIsCalculatorOpen(true)}
            className="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors"
          >
            <TrendingDown className="h-4 w-4" />
            What-If Sell
          </button>
        </div>
        
        {/* Key Metrics Overview */}
        <div className="bg-white dark:bg-gray-800 shadow rounded-lg border border-gray-200 dark:border-gray-700 p-6">
          <div className="flex items-center gap-2 mb-6">
            <Calculator className="h-5 w-5 text-blue-500" />
            <h2 className="text-xl font-semibold text-gray-900 dark:text-white">Portfolio Summary</h2>
          </div>
          
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            {/* Total Invested (Cost Basis) */}
            <div className="text-center">
              <div className="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Total Invested</div>
              <div className="text-2xl font-bold text-gray-900 dark:text-white">
                {formatCurrency(summary.total_cost_basis)}
              </div>
              <div className="text-xs text-gray-500 dark:text-gray-400 mt-1">Cost basis of sold shares</div>
            </div>
            
            {/* Total Proceeds */}
            <div className="text-center">
              <div className="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Total Proceeds</div>
              <div className="text-2xl font-bold text-gray-900 dark:text-white">
                {formatCurrency(summary.total_sell_proceeds)}
              </div>
              <div className="text-xs text-gray-500 dark:text-gray-400 mt-1">From {summary.total_sell_transactions} sales</div>
            </div>
            
            {/* Total Charges */}
            <div className="text-center">
              <div className="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Total Charges</div>
              <div className="text-2xl font-bold text-orange-600 dark:text-orange-400">
                {formatCurrency(summary.total_charges)}
              </div>
              <div className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Buy: {formatCurrency(summary.total_buy_charges || 0)} | Sell: {formatCurrency(summary.total_sell_charges || 0)}
              </div>
            </div>
            
            {/* Net Realized P/L */}
            <div className="text-center">
              <div className="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Net Realized P/L</div>
              <div className={`text-2xl font-bold ${
                summary.total_realized_profit_loss >= 0 
                  ? 'text-green-600 dark:text-green-400' 
                  : 'text-red-600 dark:text-red-400'
              }`}>
                {formatCurrency(summary.total_realized_profit_loss)}
              </div>
              <div className={`text-xs font-medium mt-1 ${
                summary.total_realized_profit_loss_percentage >= 0 
                  ? 'text-green-600 dark:text-green-400' 
                  : 'text-red-600 dark:text-red-400'
              }`}>
                {formatPercentage(summary.total_realized_profit_loss_percentage)} return
              </div>
            </div>
          </div>
        </div>

        {/* Info Banner */}
        <div className="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
          <div className="flex items-start gap-3">
            <Info className="h-5 w-5 text-blue-600 dark:text-blue-400 mt-0.5" />
            <div className="text-sm text-blue-800 dark:text-blue-200">
              <p className="font-medium mb-1">FIFO Cost Basis Method</p>
              <p>Realized profit/loss is calculated using the First-In-First-Out (FIFO) method. The oldest shares are sold first when calculating cost basis. Charges from both buy and sell transactions are included in the calculations.</p>
            </div>
          </div>
        </div>

        {/* Search */}
        <div className="relative max-w-md">
          <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <Search className="h-4 w-4 text-gray-400" />
          </div>
          <input
            type="text"
            value={search}
            onChange={handleSearchChange}
            placeholder="Search by ticker symbol..."
            className="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
          />
        </div>

        {/* Transactions Table */}
        <div className="bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-lg">
          <div className="px-4 py-5 sm:px-6 flex justify-between items-center">
            <h3 className="text-lg leading-6 font-medium text-gray-900 dark:text-white">Sell Transactions</h3>
            <span className="text-sm text-gray-500 dark:text-gray-400">
              Showing {realizedProfitLoss.data.length} of {realizedProfitLoss.meta.total} transactions
            </span>
          </div>
          
          {/* Mobile Card Layout */}
          <div className="block md:hidden divide-y divide-gray-100 dark:divide-gray-700">
            {realizedProfitLoss.data.map((transaction) => (
              <div key={transaction.id} className="p-4">
                {/* Header: Stock + P/L */}
                <div className="flex justify-between items-start mb-4">
                  <div>
                    <h3 className="font-bold text-lg text-gray-900 dark:text-white">{transaction.ticker.symbol}</h3>
                    <p className="text-sm text-gray-500 dark:text-gray-400">{transaction.ticker.company_name}</p>
                    <p className="text-xs text-gray-400 dark:text-gray-500 mt-1">
                      {new Date(transaction.transaction_date).toLocaleDateString('en-GB', { 
                        day: '2-digit', 
                        month: 'short', 
                        year: 'numeric' 
                      })}
                    </p>
                  </div>
                  <div className="text-right">
                    <p className={`text-xl font-bold ${
                      transaction.realized_profit_loss >= 0 
                        ? 'text-green-600 dark:text-green-400' 
                        : 'text-red-600 dark:text-red-400'
                    }`}>
                      {formatCurrency(transaction.realized_profit_loss)}
                    </p>
                    <p className={`text-sm font-medium ${
                      transaction.realized_profit_loss >= 0 
                        ? 'text-green-600 dark:text-green-400' 
                        : 'text-red-600 dark:text-red-400'
                    }`}>
                      {formatPercentage(transaction.realized_profit_loss_percentage)}
                    </p>
                  </div>
                </div>
                
                {/* Transaction Details - 2x2 Grid */}
                <div className="grid grid-cols-2 gap-x-6 gap-y-4 mb-4">
                  <div>
                    <p className="text-xs text-gray-400 dark:text-gray-500 mb-0.5">Shares Sold</p>
                    <p className="text-sm font-semibold text-gray-900 dark:text-white">{transaction.shares.toLocaleString()}</p>
                  </div>
                  <div>
                    <p className="text-xs text-gray-400 dark:text-gray-500 mb-0.5">Sell Price</p>
                    <p className="text-sm font-semibold text-gray-900 dark:text-white">{formatCurrency(transaction.price_per_share)}</p>
                  </div>
                  <div>
                    <p className="text-xs text-gray-400 dark:text-gray-500 mb-0.5">Proceeds</p>
                    <p className="text-sm font-semibold text-gray-900 dark:text-white">{formatCurrency(transaction.total_amount)}</p>
                  </div>
                  <div>
                    <p className="text-xs text-gray-400 dark:text-gray-500 mb-0.5">Cost Basis</p>
                    <p className="text-sm font-semibold text-gray-900 dark:text-white">{formatCurrency(transaction.cost_basis)}</p>
                  </div>
                </div>
                
                {/* Charges - Collapsible footer */}
                <div className="pt-3 border-t border-gray-100 dark:border-gray-700">
                  <div className="flex items-center justify-between">
                    <p className="text-xs text-gray-400 dark:text-gray-500">Total Charges</p>
                    <p className="text-sm font-medium text-orange-600 dark:text-orange-400">{formatCurrency(transaction.total_charges)}</p>
                  </div>
                  <p className="text-xs text-gray-400 dark:text-gray-500 mt-1">
                    Buy: {formatCurrency(transaction.buy_charges)} • Sell: {formatCurrency(transaction.sell_charges)}
                  </p>
                </div>
              </div>
            ))}
            
            {realizedProfitLoss.data.length === 0 && (
              <div className="text-center py-12 text-gray-500 dark:text-gray-400">
                No realized profit/loss transactions found
              </div>
            )}
          </div>

          {/* Desktop Table Layout */}
          <div className="hidden md:block overflow-x-auto">
            <table className="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
              <thead className="bg-gray-50 dark:bg-gray-700 sticky top-0 z-10">
                <tr>
                  <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider cursor-pointer" onClick={() => handleSort('transaction_date')}>
                    <div className="flex items-center">
                      <span>Date</span>
                      {sortBy === 'transaction_date' && (
                        <span className="ml-1">
                          {sortDirection === 'asc' ? '↑' : '↓'}
                        </span>
                      )}
                    </div>
                  </th>
                  <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Ticker
                  </th>
                  <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Shares
                  </th>
                  <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Price
                  </th>
                  <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Proceeds
                  </th>
                  <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Cost Basis
                  </th>
                  <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Charges
                  </th>
                  <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider cursor-pointer" onClick={() => handleSort('realized_profit_loss')}>
                    <div className="flex items-center">
                      <span>Realized P/L</span>
                      {sortBy === 'realized_profit_loss' && (
                        <span className="ml-1">
                          {sortDirection === 'asc' ? '↑' : '↓'}
                        </span>
                      )}
                    </div>
                  </th>
                </tr>
              </thead>
              <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                {realizedProfitLoss.data.map((transaction) => (
                  <tr 
                    key={transaction.id} 
                    className={`hover:bg-gray-50 dark:hover:bg-gray-700 `}
                  >
                    <td className="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                      {new Date(transaction.transaction_date).toLocaleDateString()}
                    </td>
                    <td className="px-4 py-2 whitespace-nowrap">
                      <div>
                        <div className="text-sm font-medium text-gray-900 dark:text-white">{transaction.ticker.symbol}</div>
                        <div className="text-xs text-gray-500 dark:text-gray-400">{transaction.ticker.company_name}</div>
                      </div>
                    </td>
                    <td className="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                      {transaction.shares.toLocaleString()}
                    </td>
                    <td className="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                      {formatCurrency(transaction.price_per_share)}
                    </td>
                    <td className="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                      {formatCurrency(transaction.total_amount)}
                    </td>
                    <td className="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                      {formatCurrency(transaction.cost_basis)}
                    </td>
                    <td className="px-4 py-2 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                      <div className="flex flex-col">
                        <span>{formatCurrency(transaction.total_charges)}</span>
                        <span className="text-xs text-gray-500 dark:text-gray-400">
                          Buy: {formatCurrency(transaction.buy_charges)}
                        </span>
                        <span className="text-xs text-gray-500 dark:text-gray-400">
                          Sell: {formatCurrency(transaction.sell_charges)}
                        </span>
                      </div>
                    </td>
                    <td className={`px-4 py-2 whitespace-nowrap text-sm font-medium ${transaction.realized_profit_loss >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'}`}>
                      <div className="flex flex-col">
                        <span className="text-base">{formatCurrency(transaction.realized_profit_loss)}</span>
                        <span className="text-sm">{formatPercentage(transaction.realized_profit_loss_percentage)}</span>
                      </div>
                    </td>
                  </tr>
                ))}
                
                {realizedProfitLoss.data.length === 0 && (
                  <tr>
                    <td colSpan={8} className="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                      No realized profit/loss transactions found
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
          
          {/* Pagination */}
          <div className="px-4 py-3 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 sm:px-6">
            <div className="flex items-center justify-between flex-col sm:flex-row gap-4">
              <div className="flex items-center gap-2">
                <span className="text-sm text-gray-700 dark:text-gray-300">Show:</span>
                <select
                  value={filters.per_page || 10}
                  onChange={(e) => handlePerPageChange(Number(e.target.value))}
                  className="text-sm border border-gray-300 dark:border-gray-600 rounded-md px-2 py-1 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                >
                  <option value={5}>5</option>
                  <option value={10}>10</option>
                  <option value={15}>15</option>
                  <option value={25}>25</option>
                  <option value={50}>50</option>
                </select>
                <span className="text-sm text-gray-700 dark:text-gray-300">per page</span>
              </div>
              
              {realizedProfitLoss.meta.last_page > 1 && (
                <nav className="isolate inline-flex -space-x-px rounded-md shadow-sm" aria-label="Pagination">
                  <button
                    onClick={() => handlePageChange(Math.max(1, realizedProfitLoss.meta.current_page - 1))}
                    disabled={realizedProfitLoss.meta.current_page === 1}
                    className="relative inline-flex items-center rounded-l-md px-2 py-2 text-gray-400 dark:text-gray-500 ring-1 ring-inset ring-gray-300 dark:ring-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 focus:z-20 focus:outline-offset-0 disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    <span className="sr-only">Previous</span>
                    <svg className="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                      <path fillRule="evenodd" d="M12.79 5.23a.75.75 0 01-.02 1.06L8.832 10l3.938 3.71a.75.75 0 11-1.04 1.08l-4.5-4.25a.75.75 0 010-1.08l4.5-4.25a.75.75 0 011.06.02z" clipRule="evenodd" />
                    </svg>
                  </button>
                  
                  <span className="relative inline-flex items-center px-4 py-2 text-sm font-semibold text-gray-900 dark:text-white ring-1 ring-inset ring-gray-300 dark:ring-gray-600">
                    {realizedProfitLoss.meta.current_page} of {realizedProfitLoss.meta.last_page}
                  </span>
                  
                  <button
                    onClick={() => handlePageChange(Math.min(realizedProfitLoss.meta.last_page, realizedProfitLoss.meta.current_page + 1))}
                    disabled={realizedProfitLoss.meta.current_page >= realizedProfitLoss.meta.last_page}
                    className="relative inline-flex items-center rounded-r-md px-2 py-2 text-gray-400 dark:text-gray-500 ring-1 ring-inset ring-gray-300 dark:ring-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 focus:z-20 focus:outline-offset-0 disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    <span className="sr-only">Next</span>
                    <svg className="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                      <path fillRule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clipRule="evenodd" />
                    </svg>
                  </button>
                </nav>
              )}
            </div>
          </div>
        </div>
      </div>

      {/* What-If Sell Calculator Modal */}
      <WhatIfSellCalculator
        holdings={currentHoldings}
        isOpen={isCalculatorOpen}
        onClose={() => setIsCalculatorOpen(false)}
      />
    </AppLayout>
  );
}
