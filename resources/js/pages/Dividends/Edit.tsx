import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { ArrowLeft } from 'lucide-react';
import { type BreadcrumbItem } from '@/types';

interface EditDividendProps {
  dividend: {
    id: number;
    ticker_id: number;
    ex_dividend_date: string;
    record_date: string;
    payment_date: string;
    amount_per_share: number;
    shares_held: number;
    total_amount: number;
    dividend_type: string;
    tax_withheld: number;
    net_amount: number;
    notes: string;
    is_reinvested: boolean;
  };
  tickers: Array<{
    id: number;
    symbol: string;
    company_name: string;
  }>;
}

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/dashboard' },
  { title: 'Dividends', href: '/dividends' },
  { title: 'Edit Dividend', href: '#' },
];

export default function EditDividend({ dividend, tickers }: EditDividendProps) {
  const [autoCalculate, setAutoCalculate] = useState(false);
  const [autoTax, setAutoTax] = useState(false);
  const TAX_RATE = 0.05; // 5% tax rate
  
  const { data, setData, put, processing, errors } = useForm({
    ticker_id: dividend.ticker_id.toString(),
    ex_dividend_date: dividend.ex_dividend_date,
    record_date: dividend.record_date || '',
    payment_date: dividend.payment_date || '',
    amount_per_share: dividend.amount_per_share.toString(),
    shares_held: dividend.shares_held.toString(),
    total_amount: dividend.total_amount.toString(),
    dividend_type: dividend.dividend_type,
    tax_withheld: dividend.tax_withheld?.toString() || '',
    net_amount: dividend.net_amount?.toString() || '',
    notes: dividend.notes || '',
    is_reinvested: dividend.is_reinvested,
  });

  const calculateTaxWithheld = () => {
    const totalAmount = parseFloat(data.total_amount) || 0;
    return (totalAmount * TAX_RATE).toFixed(2);
  };

  const calculateNetAmount = () => {
    const totalAmount = parseFloat(data.total_amount) || 0;
    const taxWithheld = parseFloat(data.tax_withheld) || 0;
    return (totalAmount - taxWithheld).toFixed(2);
  };
  
  const handleTotalAmountChange = (value: string) => {
    setData('total_amount', value);
    
    if (autoTax) {
      const newTax = calculateTaxWithheld();
      setData('tax_withheld', newTax);
      
      const newNet = calculateNetAmount();
      setData('net_amount', newNet);
    }
  };
  
  const handleTaxChange = (value: string) => {
    setData('tax_withheld', value);
    
    const newNet = calculateNetAmount();
    setData('net_amount', newNet);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    put(`/dividends/${dividend.id}`);
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Edit Dividend - Investa" />
      
      <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-6">
        <div className="flex items-center gap-4">
          <a
            href="/dividends"
            className="inline-flex items-center gap-2 text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
          >
            <ArrowLeft className="h-4 w-4" />
            Back to Dividends
          </a>
        </div>

        <div>
          <h1 className="text-3xl font-bold text-gray-900 dark:text-white">Edit Dividend</h1>
          <p className="text-gray-600 dark:text-gray-400 mt-1">Update dividend record</p>
        </div>

        <div className="max-w-2xl">
          <form onSubmit={handleSubmit} className="bg-white dark:bg-gray-800 shadow rounded-lg border p-6 space-y-6">
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div className="md:col-span-2">
                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                  Stock *
                </label>
                <select
                  value={data.ticker_id}
                  onChange={(e) => setData('ticker_id', e.target.value)}
                  className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                  required
                >
                  {tickers.map(ticker => (
                    <option key={ticker.id} value={ticker.id}>
                      {ticker.symbol} - {ticker.company_name}
                    </option>
                  ))}
                </select>
                {errors.ticker_id && <p className="mt-1 text-sm text-red-600">{errors.ticker_id}</p>}
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                  Ex-Dividend Date *
                </label>
                <input
                  type="date"
                  value={data.ex_dividend_date}
                  onChange={(e) => setData('ex_dividend_date', e.target.value)}
                  className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                  required
                />
                {errors.ex_dividend_date && <p className="mt-1 text-sm text-red-600">{errors.ex_dividend_date}</p>}
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                  Payment Date
                </label>
                <input
                  type="date"
                  value={data.payment_date}
                  onChange={(e) => setData('payment_date', e.target.value)}
                  className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                  Dividend Type *
                </label>
                <select
                  value={data.dividend_type}
                  onChange={(e) => setData('dividend_type', e.target.value)}
                  className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                  required
                >
                  <option value="regular">Regular Dividend</option>
                  <option value="special">Special Dividend</option>
                  <option value="stock">Stock Dividend</option>
                  <option value="return_of_capital">Return of Capital</option>
                </select>
              </div>

              <div>
                <div className="flex items-center gap-2 mb-2">
                  <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Auto Calculate
                  </label>
                </div>
                <div className="space-y-2">
                  <label className="inline-flex items-center">
                    <input
                      type="checkbox"
                      checked={autoCalculate}
                      onChange={(e) => setAutoCalculate(e.target.checked)}
                      className="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                    <span className="ml-2 text-sm text-gray-600 dark:text-gray-400">
                      Auto-calculate shares & totals
                    </span>
                  </label>
                  <label className="inline-flex items-center">
                    <input
                      type="checkbox"
                      checked={autoTax}
                      onChange={(e) => setAutoTax(e.target.checked)}
                      className="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                    <span className="ml-2 text-sm text-gray-600 dark:text-gray-400">
                      Auto-calculate 5% tax
                    </span>
                  </label>
                </div>
              </div>

              <div className={autoCalculate ? 'md:col-span-2' : ''}>
                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                  Amount Per Share *
                </label>
                <input
                  type="number"
                  step="0.0001"
                  value={data.amount_per_share}
                  onChange={(e) => setData('amount_per_share', e.target.value)}
                  className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                  required
                />
              </div>

              {!autoCalculate && (
                <>
                  <div>
                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                      Shares Held
                    </label>
                    <input
                      type="number"
                      value={data.shares_held}
                      onChange={(e) => setData('shares_held', e.target.value)}
                      className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    />
                  </div>

                  <div>
                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                      Total Amount
                    </label>
                    <input
                      type="number"
                      step="0.01"
                      value={data.total_amount}
                      onChange={(e) => handleTotalAmountChange(e.target.value)}
                      className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    />
                  </div>
                </>
              )}

              {!autoTax && (
                <>
                  <div>
                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                      Tax Withheld
                    </label>
                    <input
                      type="number"
                      step="0.01"
                      value={data.tax_withheld}
                      onChange={(e) => handleTaxChange(e.target.value)}
                      className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                      placeholder="0.00"
                    />
                  </div>

                  <div>
                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                      Net Amount
                    </label>
                    <input
                      type="number"
                      step="0.01"
                      value={data.net_amount}
                      onChange={(e) => setData('net_amount', e.target.value)}
                      className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                      placeholder="0.00"
                    />
                  </div>
                </>
              )}

              <div className="md:col-span-2">
                <label className="inline-flex items-center">
                  <input
                    type="checkbox"
                    checked={data.is_reinvested}
                    onChange={(e) => setData('is_reinvested', e.target.checked)}
                    className="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                  />
                  <span className="ml-2 text-sm text-gray-700 dark:text-gray-300">
                    This dividend was reinvested
                  </span>
                </label>
              </div>
            </div>

            <div className="flex justify-end gap-3 pt-6 border-t">
              <a
                href="/dividends"
                className="px-4 py-2 text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
              >
                Cancel
              </a>
              <button
                type="submit"
                disabled={processing}
                className="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
              >
                {processing ? 'Updating...' : 'Update Dividend'}
              </button>
            </div>
          </form>
        </div>
      </div>
    </AppLayout>
  );
}
