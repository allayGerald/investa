import React from 'react';

interface PerPageSelectorProps {
  perPage: number;
  onPerPageChange: (perPage: number) => void;
  options: number[];
}

export default function PerPageSelector({ perPage, onPerPageChange, options }: PerPageSelectorProps) {
  return (
    <div className="flex items-center space-x-2">
      <label htmlFor="per-page" className="text-sm text-gray-700 dark:text-gray-300">
        Show
      </label>
      <select
        id="per-page"
        value={perPage}
        onChange={(e) => onPerPageChange(Number(e.target.value))}
        className="block w-20 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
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
