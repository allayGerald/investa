import React, { useState } from 'react';
import { PieChart, Pie, Cell, ResponsiveContainer, Tooltip, Legend } from 'recharts';
import { formatCurrency, formatPercentage } from '@/lib/chargeCalculator';
import { Link, router } from '@inertiajs/react';
import { ExternalLink, ChevronLeft, ChevronRight } from 'lucide-react';

interface Holding {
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

interface PortfolioPieChartProps {
    holdings: Holding[];
}

// Color palette for different stocks
const COLORS = [
    '#3B82F6', // Blue
    '#10B981', // Green
    '#F59E0B', // Amber
    '#EF4444', // Red
    '#8B5CF6', // Purple
    '#06B6D4', // Cyan
    '#F97316', // Orange
    '#84CC16', // Lime
    '#EC4899', // Pink
    '#6B7280', // Gray
    '#14B8A6', // Teal
    '#F43F5E', // Rose
    '#A855F7', // Violet
    '#22C55E', // Green-500
    '#3B82F6', // Blue-500
];

// Custom tooltip component
const CustomTooltip = ({ active, payload }: any) => {
    if (active && payload && payload.length) {
        const data = payload[0].payload;
        return (
            <div className="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-4 shadow-lg">
                <div className="space-y-2">
                    <div className="font-semibold text-gray-900 dark:text-white">
                        {data.ticker_symbol} - {data.company_name}
                    </div>
                    <div className="text-sm text-gray-600 dark:text-gray-400">
                        {data.sector}
                    </div>
                    <div className="space-y-1 text-sm">
                        <div className="flex justify-between gap-4">
                            <span>Shares:</span>
                            <span className="font-medium">{data.total_shares.toLocaleString()}</span>
                        </div>
                        <div className="flex justify-between gap-4">
                            <span>Total Invested:</span>
                            <span className="font-medium">{formatCurrency(data.total_investment)}</span>
                        </div>
                        <div className="flex justify-between gap-4">
                            <span>Current Value:</span>
                            <span className="font-medium">{formatCurrency(data.current_value)}</span>
                        </div>
                        <div className="flex justify-between gap-4">
                            <span>Portfolio Weight:</span>
                            <span className="font-medium">{data.portfolio_weight.toFixed(1)}%</span>
                        </div>
                        <div className="flex justify-between gap-4">
                            <span>P&L:</span>
                            <span className={`font-medium ${
                                data.profit_loss >= 0 ? 'text-green-600' : 'text-red-600'
                            }`}>
                                {formatCurrency(data.profit_loss)} ({formatPercentage(data.profit_loss_percentage)})
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        );
    }
    return null;
};

// Custom legend component
const CustomLegend = ({ payload }: any) => {
    return (
        <div className="flex flex-wrap gap-2 justify-center mt-4">
            {payload.map((entry: any, index: number) => (
                <div key={index} className="flex items-center gap-2 text-sm">
                    <div 
                        className="w-3 h-3 rounded-full"
                        style={{ backgroundColor: entry.color }}
                    ></div>
                    <span className="text-gray-700 dark:text-gray-300">
                        {entry.payload.ticker_symbol} ({entry.payload.portfolio_weight.toFixed(1)}%)
                    </span>
                </div>
            ))}
        </div>
    );
};

export default function PortfolioPieChart({ holdings }: PortfolioPieChartProps) {
    const [showDetails, setShowDetails] = useState(false);
    const [currentPage, setCurrentPage] = useState(1);
    const itemsPerPage = 10;

    if (!holdings || holdings.length === 0) {
        return (
            <div className="text-center py-8">
                <div className="w-32 h-32 mx-auto mb-4 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center">
                    <div className="w-16 h-16 border-4 border-gray-300 dark:border-gray-600 rounded-full"></div>
                </div>
                <p className="text-gray-600 dark:text-gray-400">
                    No holdings to display. Start investing to see your portfolio breakdown!
                </p>
            </div>
        );
    }

    // Handle pie chart segment clicks
    const handlePieClick = (data: any) => {
        if (data && data.ticker_id) {
            router.visit(`/stocks/${data.ticker_id}`);
        }
    };

    // Prepare data for the pie chart
    const chartData = holdings.map((holding, index) => ({
        ...holding,
        fill: COLORS[index % COLORS.length],
    }));

    return (
        <div className="space-y-6">
            {/* Pie Chart */}
            <div className="h-80">
                <ResponsiveContainer width="100%" height="100%">
                    <PieChart>
                        <Pie
                            data={chartData}
                            cx="50%"
                            cy="50%"
                            outerRadius={120}
                            innerRadius={40}
                            paddingAngle={2}
                            dataKey="portfolio_weight"
                            onClick={handlePieClick}
                            style={{ cursor: 'pointer' }}
                        >
                            {chartData.map((entry, index) => (
                                <Cell 
                                    key={`cell-${index}`} 
                                    fill={entry.fill}
                                    style={{ cursor: 'pointer' }}
                                />
                            ))}
                        </Pie>
                        <Tooltip content={<CustomTooltip />} />
                        <Legend content={<CustomLegend />} />
                    </PieChart>
                </ResponsiveContainer>
            </div>

            {/* Toggle for detailed breakdown */}
            <div className="flex justify-center">
                <button
                    onClick={() => setShowDetails(!showDetails)}
                    className="text-blue-600 hover:text-blue-700 text-sm font-medium underline"
                >
                    {showDetails ? 'Hide Details' : 'Show Detailed Breakdown'}
                </button>
            </div>

            {/* Detailed table (collapsible) */}
            {showDetails && (
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b border-gray-200 dark:border-gray-700">
                                <th className="text-left py-2 text-xs font-medium text-gray-600 dark:text-gray-400">Stock</th>
                                <th className="text-right py-2 text-xs font-medium text-gray-600 dark:text-gray-400">Shares</th>
                                <th className="text-right py-2 text-xs font-medium text-gray-600 dark:text-gray-400">Invested</th>
                                <th className="text-right py-2 text-xs font-medium text-gray-600 dark:text-gray-400">Value</th>
                                <th className="text-right py-2 text-xs font-medium text-gray-600 dark:text-gray-400">P&L</th>
                                <th className="text-right py-2 text-xs font-medium text-gray-600 dark:text-gray-400">Weight</th>
                            </tr>
                        </thead>
                        <tbody>
                            {holdings
                                .slice((currentPage - 1) * itemsPerPage, currentPage * itemsPerPage)
                                .map((holding, index) => {
                                    const originalIndex = (currentPage - 1) * itemsPerPage + index;
                                    return (
                                        <tr key={holding.ticker_symbol} className="border-b border-gray-100 dark:border-gray-700 last:border-b-0 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                            <td className="py-2">
                                                <Link 
                                                    href={`/stocks/${holding.ticker_id}`}
                                                    className="flex items-center gap-2 hover:text-blue-600 transition-colors group"
                                                >
                                                    <div 
                                                        className="w-3 h-3 rounded-full"
                                                        style={{ backgroundColor: COLORS[originalIndex % COLORS.length] }}
                                                    ></div>
                                                    <div className="flex-1">
                                                        <div className="flex items-center gap-1">
                                                            <p className="font-medium text-gray-900 dark:text-white group-hover:text-blue-600">{holding.ticker_symbol}</p>
                                                            <ExternalLink className="h-3 w-3 text-gray-400 opacity-0 group-hover:opacity-100 transition-opacity" />
                                                        </div>
                                                        <p className="text-xs text-gray-500 dark:text-gray-500">{holding.sector}</p>
                                                    </div>
                                                </Link>
                                            </td>
                                            <td className="py-2 text-right">
                                                <p className="font-medium text-gray-900 dark:text-white">{holding.total_shares.toLocaleString()}</p>
                                            </td>
                                            <td className="py-2 text-right">
                                                <p className="font-medium text-gray-900 dark:text-white">{formatCurrency(holding.total_investment)}</p>
                                            </td>
                                            <td className="py-2 text-right">
                                                <p className="font-medium text-gray-900 dark:text-white">{formatCurrency(holding.current_value)}</p>
                                            </td>
                                            <td className="py-2 text-right">
                                                <div className="bg-gray-50 dark:bg-gray-800 p-2 rounded-lg inline-block min-w-[160px]">
                                                    <div className="flex justify-between items-center mb-1">
                                                        <span className="text-xs font-medium text-gray-900 dark:text-gray-100">P&L</span>
                                                        <span className={`text-xs font-semibold ${
                                                            holding.profit_loss >= 0 ? 'text-green-600' : 'text-red-600'
                                                        }`}>
                                                            {((holding.profit_loss / holding.total_investment) * 100).toFixed(2)}%
                                                        </span>
                                                    </div>
                                                    
                                                    <div className="space-y-1 text-xs">
                                                        <div className="flex justify-between">
                                                            <span className="text-gray-600 dark:text-gray-400">Market:</span>
                                                            <span className="text-gray-900 dark:text-gray-100 font-medium">
                                                                {formatCurrency(holding.current_value)}
                                                            </span>
                                                        </div>
                                                        <div className="flex justify-between">
                                                            <span className="text-gray-600 dark:text-gray-400">Invested:</span>
                                                            <span className="text-gray-900 dark:text-gray-100">
                                                                {formatCurrency(holding.total_investment)}
                                                            </span>
                                                        </div>
                                                        <div className="flex justify-between border-t border-gray-200 dark:border-gray-700 pt-1">
                                                            <span className="font-medium text-gray-900 dark:text-gray-100">P&L:</span>
                                                            <span className={`font-medium ${
                                                                holding.profit_loss >= 0 ? 'text-green-600' : 'text-red-600'
                                                            }`}>
                                                                {formatCurrency(holding.profit_loss)}
                                                            </span>
                                                        </div>
                                                    </div>
                                                    
                                                    <div className="mt-1 text-xs text-gray-500 dark:text-gray-400 italic">
                                                        *Gross P&L (excludes charges)
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="py-2 text-right">
                                                <p className="text-sm font-medium text-gray-900 dark:text-white">
                                                    {holding.portfolio_weight.toFixed(1)}%
                                                </p>
                                            </td>
                                        </tr>
                                    );
                                })}
                        </tbody>
                    </table>
                    
                    {/* Simple pagination for large portfolios */}
                    {holdings.length > itemsPerPage && (
                        <div className="flex items-center justify-between px-4 py-3 border-t border-gray-200 dark:border-gray-700">
                            <div className="text-sm text-gray-700 dark:text-gray-300">
                                Showing {((currentPage - 1) * itemsPerPage) + 1} to {Math.min(currentPage * itemsPerPage, holdings.length)} of {holdings.length} holdings
                            </div>
                            <div className="flex items-center space-x-2">
                                <button
                                    onClick={() => setCurrentPage(prev => Math.max(prev - 1, 1))}
                                    disabled={currentPage === 1}
                                    className="p-2 rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <ChevronLeft className="h-4 w-4" />
                                </button>
                                <span className="text-sm text-gray-700 dark:text-gray-300">
                                    Page {currentPage} of {Math.ceil(holdings.length / itemsPerPage)}
                                </span>
                                <button
                                    onClick={() => setCurrentPage(prev => Math.min(prev + 1, Math.ceil(holdings.length / itemsPerPage)))}
                                    disabled={currentPage === Math.ceil(holdings.length / itemsPerPage)}
                                    className="p-2 rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <ChevronRight className="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
