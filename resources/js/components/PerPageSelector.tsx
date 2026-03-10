import { router } from '@inertiajs/react';

interface PerPageSelectorProps {
    currentPerPage: number;
    options?: number[];
    preserveState?: boolean;
    preserveScroll?: boolean;
    className?: string;
}

export default function PerPageSelector({ 
    currentPerPage, 
    options = [5, 10, 15, 25, 50],
    preserveState = true,
    preserveScroll = true,
    className = ""
}: PerPageSelectorProps) {
    const handlePerPageChange = (perPage: number) => {
        const url = new URL(window.location.href);
        url.searchParams.set('per_page', perPage.toString());
        url.searchParams.delete('page'); // Reset to first page when changing per_page
        
        router.visit(url.toString(), {
            preserveState,
            preserveScroll,
        });
    };

    return (
        <div className={`flex items-center space-x-2 ${className}`}>
            <label htmlFor="per-page" className="text-sm font-medium text-gray-700 dark:text-gray-300">
                Show:
            </label>
            <select
                id="per-page"
                value={currentPerPage}
                onChange={(e) => handlePerPageChange(parseInt(e.target.value))}
                className="rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-1 text-sm text-gray-900 dark:text-gray-100 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
            >
                {options.map((option) => (
                    <option key={option} value={option}>
                        {option}
                    </option>
                ))}
            </select>
            <span className="text-sm text-gray-700 dark:text-gray-300">per page</span>
        </div>
    );
}
