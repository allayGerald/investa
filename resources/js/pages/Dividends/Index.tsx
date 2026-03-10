import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { formatCurrency, formatPercentage } from '@/lib/formatters';
import { debounce } from 'lodash';
import { router } from '@inertiajs/react';
import { Search, Plus, TrendingUp, DollarSign, Calendar, Filter } from 'lucide-react';
import { type BreadcrumbItem } from '@/types';

interface DividendProps {
  dividends: {
    data: Array<{
      id: number;
      ticker_id: number;
      ex_dividend_date: string;
      payment_date: string;
      amount_per_share: number;
      shares_held: number;
      total_amount: number;
      dividend_type: string;
      tax_withheld: number;
      net_amount: number;
      is_reinvested: boolean;
      ticker_symbol: string;
      ticker_company_name: string;
    }>;
    meta: {
      current_page: number;
      total: number;
      last_page: number;
    };
  };
  summary: {
    total_dividend_payments: number;
    total_dividends_received: number;
    total_net_dividends: number;
    current_year_dividends: number;
    dividend_paying_stocks: number;
    estimated_annual_yield: number;
    monthly_trend: Array<{
      year: number;
      month: number;
      total_dividends: number;
      dividend_count: number;
    }>;
  };
  tickers: Array<{
    id: number;
    symbol: string;
    company_name: string;
  }>;
  filters: {
    search?: string;
    ticker_id?: number;
    dividend_type?: string;
    year?: number;
    per_page?: number;
  };
}

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/dashboard' },
  { title: 'Dividends', href: '/dividends' },
];

const dividendTypeColors = {
  regular: 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-400',
  special: 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-400',
  stock: 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-400',
  return_of_capital: 'bg-orange-100 text-orange-800 dark:bg-orange-900/20 dark:text-orange-400',
};

export default function DividendsIndex({ dividends, summary, tickers, filters }: DividendProps) {
  const [search, setSearch] = useState(filters.search || '');
  const [showFilters, setShowFilters] = useState(false);

  const debouncedSearch = debounce((value: string) => {
    router.get('/dividends', { 
      ...filters,
      search: value,
      page: 1
    }, { 
      preserveState: true,
      replace: true 
    });
  }, 500);

  const handleSearchChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const value = e.target.value;
    setSearch(value);
    debouncedSearch(value);
  };

  const handleFilterChange = (key: string, value: any) => {
    router.get('/dividends', { 
      ...filters,
      [key]: value,
      page: 1
    }, { 
      preserveState: true,
      replace: true 
    });
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Dividends - Investa" />
      
      <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-6">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <h1 className="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white">Dividends</h1>
            <p className="text-sm text-gray-600 dark:text-gray-400 mt-1">Track your dividend income and yields</p>
          </div>
          <Link
            href="/dividends/create"
            className="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-xl hover:from-blue-700 hover:to-indigo-700 transition-all shadow-lg shadow-blue-500/25 font-medium"
          >
            <Plus className="h-5 w-5" />
            <span>Add Dividend</span>
          </Link>
        </div>

        {/* Summary Cards */}
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
          <div className="bg-white dark:bg-gray-800 p-6 rounded-lg shadow border">
            <div className="flex items-center gap-3">
              <DollarSign className="h-8 w-8 text-green-500" />
              <div>
                <p className="text-sm text-gray-500 dark:text-gray-400">Gross Received</p>
                <p className="text-2xl font-bold text-gray-900 dark:text-white">
                  {formatCurrency(summary.total_dividends_received)}
                </p>
                <p className="text-xs text-gray-500 dark:text-gray-400">
                  Net: {formatCurrency(summary.total_net_dividends)}
                </p>
              </div>
            </div>
          </div>

          <div className="bg-gradient-to-r from-blue-500 to-blue-600 p-6 rounded-lg shadow text-white">
            <div className="flex items-center gap-3">
              <Calendar className="h-8 w-8 text-white" />
              <div>
                <p className="text-sm text-blue-100">Net Amount (After Tax)</p>
                <p className="text-2xl font-bold text-white">
                  {formatCurrency(summary.total_net_dividends)}
                </p>
                <p className="text-xs text-blue-100">
                  Tax: {formatCurrency(summary.total_dividends_received - summary.total_net_dividends)}
                </p>
              </div>
            </div>
          </div>

          <div className="bg-white dark:bg-gray-800 p-6 rounded-lg shadow border">
            <div className="flex items-center gap-3">
              <Calendar className="h-8 w-8 text-orange-500" />
              <div>
                <p className="text-sm text-gray-500 dark:text-gray-400">This Year (Net)</p>
                <p className="text-2xl font-bold text-gray-900 dark:text-white">
                  {formatCurrency(summary.current_year_dividends * 0.95)}
                </p>
                <p className="text-xs text-gray-500 dark:text-gray-400">
                  Gross: {formatCurrency(summary.current_year_dividends)}
                </p>
              </div>
            </div>
          </div>

          <div className="bg-white dark:bg-gray-800 p-6 rounded-lg shadow border">
            <div className="flex items-center gap-3">
              <TrendingUp className="h-8 w-8 text-purple-500" />
              <div>
                <p className="text-sm text-gray-500 dark:text-gray-400">Portfolio Yield</p>
                <p className="text-2xl font-bold text-gray-900 dark:text-white">
                  {formatPercentage(summary.estimated_annual_yield)}
                </p>
                <p className="text-xs text-gray-500 dark:text-gray-400">
                  {summary.dividend_paying_stocks} stocks, {summary.total_dividend_payments} payments
                </p>
              </div>
            </div>
          </div>
        </div>

        {/* Search & Filters */}
        <div className="bg-white dark:bg-gray-800 rounded-xl shadow border overflow-hidden">
          {/* Search Bar */}
          <div className="p-4 border-b border-gray-100 dark:border-gray-700">
            <div className="flex gap-3">
              <div className="relative flex-1">
                <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                <input
                  type="text"
                  value={search}
                  onChange={handleSearchChange}
                  placeholder="Search dividends..."
                  className="w-full pl-10 pr-4 py-2.5 border border-gray-200 dark:border-gray-600 rounded-xl bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-white placeholder-gray-400 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:bg-white dark:focus:bg-gray-700"
                />
              </div>
              <button
                onClick={() => setShowFilters(!showFilters)}
                className={`inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium rounded-xl transition-all ${
                  showFilters 
                    ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' 
                    : 'text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600'
                }`}
              >
                <Filter className="h-4 w-4" />
                <span className="hidden sm:inline">Filters</span>
                {(filters.ticker_id || filters.dividend_type || filters.year) && (
                  <span className="w-2 h-2 bg-blue-500 rounded-full"></span>
                )}
              </button>
            </div>
          </div>

          {/* Filter Options */}
          {showFilters && (
            <div className="p-4 bg-gray-50 dark:bg-gray-700/30">
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                  <label className="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Stock</label>
                  <select
                    value={filters.ticker_id || ''}
                    onChange={(e) => handleFilterChange('ticker_id', e.target.value || null)}
                    className="w-full px-3 py-2 text-sm border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                  >
                    <option value="">All Stocks</option>
                    {tickers.map(ticker => (
                      <option key={ticker.id} value={ticker.id}>
                        {ticker.symbol} - {ticker.company_name}
                      </option>
                    ))}
                  </select>
                </div>

                <div>
                  <label className="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Type</label>
                  <select
                    value={filters.dividend_type || ''}
                    onChange={(e) => handleFilterChange('dividend_type', e.target.value || null)}
                    className="w-full px-3 py-2 text-sm border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                  >
                    <option value="">All Types</option>
                    <option value="regular">Regular</option>
                    <option value="special">Special</option>
                    <option value="stock">Stock</option>
                    <option value="return_of_capital">Return of Capital</option>
                  </select>
                </div>

                <div>
                  <label className="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Year</label>
                  <select
                    value={filters.year || ''}
                    onChange={(e) => handleFilterChange('year', e.target.value || null)}
                    className="w-full px-3 py-2 text-sm border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500"
                  >
                    <option value="">All Years</option>
                    {Array.from({ length: 5 }, (_, i) => new Date().getFullYear() - i).map(year => (
                      <option key={year} value={year}>{year}</option>
                    ))}
                  </select>
                </div>
              </div>
              
              {/* Clear Filters */}
              {(filters.ticker_id || filters.dividend_type || filters.year) && (
                <button
                  onClick={() => {
                    handleFilterChange('ticker_id', null);
                    handleFilterChange('dividend_type', null);
                    handleFilterChange('year', null);
                  }}
                  className="mt-3 text-sm text-blue-600 dark:text-blue-400 hover:underline"
                >
                  Clear all filters
                </button>
              )}
            </div>
          )}
        </div>

        {/* Dividends Table */}
        <div className="bg-white dark:bg-gray-800 shadow rounded-lg border">
          <div className="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
            <h3 className="text-lg font-medium text-gray-900 dark:text-white">Dividend History</h3>
          </div>

          {/* Mobile Cards - Clean Design */}
          <div className="md:hidden divide-y divide-gray-100 dark:divide-gray-700">
            {dividends.data.map((dividend) => (
              <div key={dividend.id} className="p-4">
                {/* Header: Stock info + Badge */}
                <div className="flex justify-between items-start mb-4">
                  <div>
                    <h3 className="font-bold text-gray-900 dark:text-white text-lg">{dividend.ticker_symbol}</h3>
                    <p className="text-sm text-gray-500 dark:text-gray-400">
                      {dividend.ticker_company_name}
                    </p>
                  </div>
                  <span className={`px-2.5 py-1 text-xs font-medium rounded-full ${dividendTypeColors[dividend.dividend_type as keyof typeof dividendTypeColors]}`}>
                    {dividend.dividend_type}
                  </span>
                </div>
                
                {/* Net Amount - Hero display */}
                <div className="bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 rounded-xl p-4 mb-4">
                  <p className="text-xs text-gray-500 dark:text-gray-400 mb-1">Net Amount Received</p>
                  <p className="text-2xl font-bold text-blue-600 dark:text-blue-400">
                    {formatCurrency(dividend.net_amount || dividend.total_amount - (dividend.tax_withheld || 0))}
                  </p>
                </div>

                {/* Details in 2x2 grid */}
                <div className="grid grid-cols-2 gap-x-6 gap-y-3 mb-4">
                  <div>
                    <p className="text-xs text-gray-400 dark:text-gray-500">Rate/Share</p>
                    <p className="text-sm font-semibold text-gray-900 dark:text-white">{formatCurrency(dividend.amount_per_share)}</p>
                  </div>
                  <div>
                    <p className="text-xs text-gray-400 dark:text-gray-500">Shares Held</p>
                    <p className="text-sm font-semibold text-gray-900 dark:text-white">{dividend.shares_held.toLocaleString()}</p>
                  </div>
                  <div>
                    <p className="text-xs text-gray-400 dark:text-gray-500">Gross Amount</p>
                    <p className="text-sm font-semibold text-gray-900 dark:text-white">{formatCurrency(dividend.total_amount)}</p>
                  </div>
                  <div>
                    <p className="text-xs text-gray-400 dark:text-gray-500">Tax (5%)</p>
                    <p className="text-sm font-semibold text-red-600 dark:text-red-400">
                      -{dividend.tax_withheld ? formatCurrency(dividend.tax_withheld) : '0.00'}
                    </p>
                  </div>
                </div>
                
                {/* Dates - subtle footer */}
                <div className="flex items-center gap-4 text-xs text-gray-400 dark:text-gray-500 pt-3 border-t border-gray-100 dark:border-gray-700">
                  <span>
                    Ex: {new Date(dividend.ex_dividend_date).toLocaleDateString('en-GB', { 
                      day: '2-digit', 
                      month: 'short', 
                      year: 'numeric' 
                    })}
                  </span>
                  <span>•</span>
                  <span>
                    Pay: {dividend.payment_date ? new Date(dividend.payment_date).toLocaleDateString('en-GB', { 
                      day: '2-digit', 
                      month: 'short', 
                      year: 'numeric' 
                    }) : 'TBD'}
                  </span>
                </div>
              </div>
            ))}
          </div>

          {/* Desktop Table */}
          <div className="hidden md:block overflow-x-auto">
            <table className="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
              <thead className="bg-gray-50 dark:bg-gray-700">
                <tr>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Stock
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Ex-Date
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Type
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Per Share
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Shares
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Gross Amount
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Tax
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Net Amount
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                {dividends.data.map((dividend) => (
                  <tr key={dividend.id} className="hover:bg-gray-50 dark:hover:bg-gray-700">
                    <td className="px-6 py-4 whitespace-nowrap">
                      <div>
                        <div className="text-sm font-medium text-gray-900 dark:text-white">
                          {dividend.ticker_symbol}
                        </div>
                        <div className="text-sm text-gray-500 dark:text-gray-400">
                          {dividend.ticker_company_name}
                        </div>
                      </div>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                      {new Date(dividend.ex_dividend_date).toLocaleDateString()}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <span className={`px-2 py-1 text-xs font-medium rounded-full ${dividendTypeColors[dividend.dividend_type as keyof typeof dividendTypeColors]}`}>
                        {dividend.dividend_type}
                      </span>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                      {formatCurrency(dividend.amount_per_share)}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                      {dividend.shares_held.toLocaleString()}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                      {formatCurrency(dividend.total_amount)}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-red-600 dark:text-red-400">
                      {dividend.tax_withheld ? formatCurrency(dividend.tax_withheld) : '0.00'}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm font-bold text-blue-600 dark:text-blue-400">
                      {formatCurrency(dividend.net_amount || dividend.total_amount - (dividend.tax_withheld || 0))}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm font-medium">
                      <Link
                        href={`/dividends/${dividend.id}/edit`}
                        className="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300"
                      >
                        Edit
                      </Link>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {dividends.data.length === 0 && (
            <div className="text-center py-12">
              <p className="text-gray-500 dark:text-gray-400">No dividend records found</p>
              <Link
                href="/dividends/create"
                className="mt-2 inline-flex items-center gap-2 text-blue-600 hover:text-blue-700 dark:text-blue-400"
              >
                <Plus className="h-4 w-4" />
                Add your first dividend
              </Link>
            </div>
          )}
        </div>
      </div>
    </AppLayout>
  );
}
