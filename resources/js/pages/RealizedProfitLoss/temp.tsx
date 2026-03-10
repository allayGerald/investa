import React, { useState, useEffect } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { formatCurrency, formatPercentage } from '@/lib/formatters';
import { debounce } from 'lodash';
import { router } from '@inertiajs/react';
import { Filter, Search, TrendingUp, TrendingDown } from 'lucide-react';
import PortfolioPieChart from '@/components/PortfolioPieChart';
import { type BreadcrumbItem } from '@/types';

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
      buy_transactions_used: Array<{
        transaction_id: number;
        date: string;
        shares_used: number;
        cost_basis: number;
      }>;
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

export default function RealizedProfitLoss({ realizedProfitLoss, summary, filters }: RealizedProfitLossProps) {
  const [search, setSearch] = useState(filters.search || '');
  const [sortBy, setSortBy] = useState(filters.sort_by || 'transaction_date');
  const [sortDirection, setSortDirection] = useState(filters.sort_direction || 'desc');
  const [showFilters, setShowFilters] = useState(false);
  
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
      page: 1 // Reset to first page when sorting changes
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
      page: 1 // Reset to first page when per_page changes
    }, { 
      preserveState: true,
      replace: true 
    });
  };
  
  // Format data for PortfolioPieChart component
  const pieChartData = summary.by_ticker
    .filter(ticker => ticker.realized_profit_loss !== 0)
    .map(ticker => ({
      ticker_id: ticker.ticker_id,
      ticker_symbol: ticker.symbol,
      company_name: ticker.company_name,
      sector: ticker.sector,
      total_shares: ticker.shares_sold,
      average_price: 0,
      current_price: 0,
      total_investment: ticker.cost_basis,
      current_value: ticker.sell_proceeds,
      profit_loss: ticker.realized_profit_loss,
      profit_loss_percentage: ticker.realized_profit_loss_percentage,
      portfolio_weight: Math.abs(ticker.realized_profit_loss) / Math.abs(summary.total_realized_profit_loss) * 100
    }));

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
        </div>
        
        {/* Filters and Controls */}
        <div className="space-y-4">
          {/* Filter Toggle and Search */}
          <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div className="flex items-center gap-4">
              <button
                onClick={() => setShowFilters(!showFilters)}
                className="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
              >
                <Filter className="h-4 w-4" />
                Filters
              </button>
              
              {/* Results count - mobile */}
              <div className="text-sm text-gray-600 dark:text-gray-400 sm:hidden">
                {realizedProfitLoss.meta.total} results
              </div>
            </div>
            
            {/* Search */}
            <div className="relative flex-1 max-w-md">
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
          </div>
        </div>
          
        {/* Summary Cards */}
        <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
          {/* Total Realized P/L */}
          <div className={`bg-white dark:bg-gray-800 overflow-hidden shadow rounded-lg border ${summary.total_realized_profit_loss >= 0 ? 'border-green-200 dark:border-green-900' : 'border-red-200 dark:border-red-900'}`}>
            <div className="px-4 py-5 sm:p-6">
              <dt className="text-sm font-medium text-gray-500 dark:text-gray-400 truncate">Total Realized Profit/Loss</dt>
              <dd className={`mt-1 text-3xl font-semibold ${summary.total_realized_profit_loss >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'}`}>
                {formatCurrency(summary.total_realized_profit_loss)}
              </dd>
              <dd className={`mt-1 text-sm font-medium ${summary.total_realized_profit_loss_percentage >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'}`}>
                {formatPercentage(summary.total_realized_profit_loss_percentage)}
              </dd>
            </div>
          </div>
          
          {/* Total Sell Proceeds */}
          <div className="bg-white dark:bg-gray-800 overflow-hidden shadow rounded-lg border border-gray-200 dark:border-gray-700">
            <div className="px-4 py-5 sm:p-6">
              <dt className="text-sm font-medium text-gray-500 dark:text-gray-400 truncate">Total Sell Proceeds</dt>
              <dd className="mt-1 text-3xl font-semibold text-gray-900 dark:text-white">
                {formatCurrency(summary.total_sell_proceeds)}
              </dd>
              <dd className="mt-1 text-sm font-medium text-gray-500 dark:text-gray-400">
                From {summary.total_sell_transactions} sell transactions
              </dd>
            </div>
          </div>
          
          {/* Total Cost Basis */}
          <div className="bg-white dark:bg-gray-800 overflow-hidden shadow rounded-lg border border-gray-200 dark:border-gray-700">
            <div className="px-4 py-5 sm:p-6">
              <dt className="text-sm font-medium text-gray-500 dark:text-gray-400 truncate">Total Cost Basis</dt>
              <dd className="mt-1 text-3xl font-semibold text-gray-900 dark:text-white">
                {formatCurrency(summary.total_cost_basis)}
              </dd>
              <dd className="mt-1 text-sm font-medium text-gray-500 dark:text-gray-400">
                FIFO method applied
              </dd>
            </div>
          </div>
          
          {/* Total Charges */}
          <div className="bg-white dark:bg-gray-800 overflow-hidden shadow rounded-lg border border-gray-200 dark:border-gray-700">
            <div className="px-4 py-5 sm:p-6">
              <dt className="text-sm font-medium text-gray-500 dark:text-gray-400 truncate">Total Charges</dt>
              <dd className="mt-1 text-3xl font-semibold text-gray-900 dark:text-white">
                {formatCurrency(summary.total_charges)}
              </dd>
              <dd className="mt-1 text-sm font-medium text-gray-500 dark:text-gray-400">
                Buy & sell transaction fees
              </dd>
            </div>
          </div>
        </div>
        
        {/* Visualization */}
        {pieChartData.length > 0 && (
          <div className="mt-8 bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-lg p-6">
            <h2 className="text-lg font-medium text-gray-900 dark:text-white mb-4">Realized Profit/Loss by Stock</h2>
            <PortfolioPieChart holdings={pieChartData} />
          </div>
        )}
        
        {/* Transactions List */}
        <div className="mt-8">
          <div className="bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-lg">
            <div className="px-4 py-5 sm:px-6 flex justify-between items-center">
              <h3 className="text-lg leading-6 font-medium text-gray-900 dark:text-white">Sell Transactions</h3>
              <span className="text-sm text-gray-500 dark:text-gray-400">
                Showing {realizedProfitLoss.data.length} of {realizedProfitLoss.meta.total} transactions
              </span>
            </div>
            
            <div className="overflow-x-auto">
              <table className="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead className="bg-gray-50 dark:bg-gray-700">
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
                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider cursor-pointer" onClick={() => handleSort('ticker.symbol')}>
                      <div className="flex items-center">
                        <span>Ticker</span>
                        {sortBy === 'ticker.symbol' && (
                          <span className="ml-1">
                            {sortDirection === 'asc' ? '↑' : '↓'}
                          </span>
                        )}
                      </div>
                    </th>
                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider cursor-pointer" onClick={() => handleSort('shares')}>
                      <div className="flex items-center">
                        <span>Shares</span>
                        {sortBy === 'shares' && (
                          <span className="ml-1">
                            {sortDirection === 'asc' ? '↑' : '↓'}
                          </span>
                        )}
                      </div>
                    </th>
                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                      Price
                    </th>
                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                      Sell Amount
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
                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider cursor-pointer" onClick={() => handleSort('realized_profit_loss_percentage')}>
                      <div className="flex items-center">
                        <span>P/L %</span>
                        {sortBy === 'realized_profit_loss_percentage' && (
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
                    <tr key={transaction.id} className="hover:bg-gray-50 dark:hover:bg-gray-700">
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                        {new Date(transaction.transaction_date).toLocaleDateString()}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                        {transaction.ticker.symbol}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                        {transaction.shares.toLocaleString()}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                        {formatCurrency(transaction.price_per_share)}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                        {formatCurrency(transaction.total_amount)}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                        {formatCurrency(transaction.cost_basis)}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                        <div className="flex flex-col">
                          <span>{formatCurrency(transaction.total_charges)}</span>
                          <span className="text-xs text-gray-500 dark:text-gray-400">
                            Buy: {formatCurrency(transaction.buy_charges)} | Sell: {formatCurrency(transaction.sell_charges)}
                          </span>
                        </div>
                      </td>
                      <td className={`px-6 py-4 whitespace-nowrap text-sm font-medium ${transaction.realized_profit_loss >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'}`}>
                        {formatCurrency(transaction.realized_profit_loss)}
                      </td>
                      <td className={`px-6 py-4 whitespace-nowrap text-sm ${transaction.realized_profit_loss_percentage >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'}`}>
                        {formatPercentage(transaction.realized_profit_loss_percentage)}
                      </td>
                    </tr>
                  ))}
                  
                  {realizedProfitLoss.data.length === 0 && (
                    <tr>
                      <td colSpan={9} className="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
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
                    
                    {/* Page numbers */}
                    {Array.from({ length: realizedProfitLoss.meta.last_page }, (_, i) => i + 1).map((page) => (
                      <button
                        key={page}
                        onClick={() => handlePageChange(page)}
                        className={`relative inline-flex items-center px-4 py-2 text-sm font-semibold ${
                          page === realizedProfitLoss.meta.current_page
                            ? 'z-10 bg-blue-600 text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600'
                            : 'text-gray-900 dark:text-gray-100 ring-1 ring-inset ring-gray-300 dark:ring-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 focus:z-20 focus:outline-offset-0'
                        }`}
                      >
                        {page}
                      </button>
                    ))}
                    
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
      </div>
    </AppLayout>
  );
}
