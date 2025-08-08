<?php

namespace Database\Seeders;

use App\Models\StockPrice;
use App\Models\Ticker;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TickerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $dseTickers = [
            ['symbol' => 'CRDB', 'company_name' => 'CRDB Bank Plc', 'sector' => 'Banking'],
            ['symbol' => 'NMB', 'company_name' => 'NMB Bank Plc', 'sector' => 'Banking'],
            ['symbol' => 'DCB', 'company_name' => 'Diamond Trust Bank Tanzania Ltd', 'sector' => 'Banking'],
            ['symbol' => 'NICO', 'company_name' => 'NICOL Investment Ltd', 'sector' => 'Investment'],
            ['symbol' => 'DSE', 'company_name' => 'Dar es Salaam Stock Exchange Plc', 'sector' => 'Financial Services'],
            ['symbol' => 'KA', 'company_name' => 'Kenya Airways Plc', 'sector' => 'Aviation'],
            ['symbol' => 'SWIS', 'company_name' => 'Swissport Tanzania Plc', 'sector' => 'Aviation Services'],
            ['symbol' => 'TCC', 'company_name' => 'Tanzania Cigarette Company Ltd', 'sector' => 'Manufacturing'],
            ['symbol' => 'TOL', 'company_name' => 'Tanzania Oxygen Ltd', 'sector' => 'Manufacturing'],
            ['symbol' => 'TBL', 'company_name' => 'Tanzania Breweries Ltd', 'sector' => 'Beverages'],
            ['symbol' => 'TPCC', 'company_name' => 'Tanzania Portland Cement Company Ltd', 'sector' => 'Construction'],
            ['symbol' => 'MUCOBA', 'company_name' => 'Mufindi Community Bank Ltd', 'sector' => 'Banking'],
            ['symbol' => 'JATU', 'company_name' => 'Jatu Coffee Processors Ltd', 'sector' => 'Agriculture'],
            ['symbol' => 'AFRIPRISE', 'company_name' => 'Afriprise Investment Ltd', 'sector' => 'Investment'],
            ['symbol' => 'VODA', 'company_name' => 'Vodacom Tanzania Plc', 'sector' => 'Telecommunications'],
        ];

        foreach ($dseTickers as $tickerData) {
            $ticker = Ticker::create($tickerData);
            
            // Add current stock prices from Excel data (as of latest transactions)
            $currentPrices = [
                'CRDB' => 1330.00,  // Current share price from Excel
                'NMB' => 7550.00,   // Current share price from Excel
                'DCB' => 155.00,    // Current share price from Excel
                'NICO' => 2090.00,  // Current share price from Excel (NICOL in our data)
                'DSE' => 3510.00,   // Current share price from Excel
                'KA' => 105.00,     // Estimated current price
                'SWIS' => 2190.00,  // Estimated current price
                'TCC' => 15380.00,  // Estimated current price
                'TOL' => 800.00,    // Estimated current price
                'TBL' => 8610.00,   // Estimated current price
                'TPCC' => 5820.00,  // Estimated current price
                'MUCOBA' => 400.00, // Estimated current price
                'JATU' => 460.00,   // Estimated current price
                'AFRIPRISE' => 400.00, // Estimated current price
                'VODA' => 580.00,   // Estimated current price
            ];
            
            // Map NICOL to NICO for consistency with Excel data
            if ($ticker->symbol === 'NICOL') {
                $priceKey = 'NICO';
            } else {
                $priceKey = $ticker->symbol;
            }
            
            if (isset($currentPrices[$priceKey])) {
                StockPrice::create([
                    'ticker_id' => $ticker->id,
                    'closing_price' => $currentPrices[$priceKey],
                    'price_date' => now(),
                ]);
            }
        }
    }
}
