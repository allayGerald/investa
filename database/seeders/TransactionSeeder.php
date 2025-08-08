<?php

namespace Database\Seeders;

use App\Models\Ticker;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'test@example.com')->first();
        
        if (!$user) {
            $this->command->error('Test user not found. Please run the main DatabaseSeeder first.');
            return;
        }

        $transactions = [
            ['date' => '2024-01-15', 'ticker' => 'VODA', 'shares' => 200, 'price' => 850.00, 'total_paid' => 174080.00, 'charges' => 4080.00],
            ['date' => '2024-02-08', 'ticker' => 'TBL', 'shares' => 75, 'price' => 4200.00, 'total_paid' => 322365.00, 'charges' => 7365.00],
            ['date' => '2024-02-22', 'ticker' => 'NMB', 'shares' => 150, 'price' => 5800.00, 'total_paid' => 890820.00, 'charges' => 20820.00],
            ['date' => '2024-03-05', 'ticker' => 'TPCC', 'shares' => 300, 'price' => 1250.00, 'total_paid' => 384375.00, 'charges' => 9375.00],
            ['date' => '2024-03-18', 'ticker' => 'TCC', 'shares' => 80, 'price' => 2800.00, 'total_paid' => 229344.00, 'charges' => 5344.00],
            ['date' => '2024-04-12', 'ticker' => 'CRDB', 'shares' => 400, 'price' => 920.00, 'total_paid' => 377632.00, 'charges' => 9632.00],
            ['date' => '2024-04-25', 'ticker' => 'SWIS', 'shares' => 120, 'price' => 1680.00, 'total_paid' => 207072.00, 'charges' => 5472.00],
            ['date' => '2024-05-10', 'ticker' => 'DSE', 'shares' => 60, 'price' => 3150.00, 'total_paid' => 193509.00, 'charges' => 4509.00],
            ['date' => '2024-05-28', 'ticker' => 'TOL', 'shares' => 250, 'price' => 780.00, 'total_paid' => 199695.00, 'charges' => 4695.00],
            ['date' => '2024-06-14', 'ticker' => 'MUCOBA', 'shares' => 180, 'price' => 1420.00, 'total_paid' => 262128.00, 'charges' => 6528.00],
            ['date' => '2024-06-30', 'ticker' => 'JATU', 'shares' => 90, 'price' => 2100.00, 'total_paid' => 193509.00, 'charges' => 4509.00],
            ['date' => '2024-07-16', 'ticker' => 'AFRIPRISE', 'shares' => 220, 'price' => 1350.00, 'total_paid' => 304335.00, 'charges' => 7335.00],
            ['date' => '2024-08-02', 'ticker' => 'KA', 'shares' => 350, 'price' => 450.00, 'total_paid' => 161438.00, 'charges' => 3938.00],
            ['date' => '2024-08-20', 'ticker' => 'DCB', 'shares' => 500, 'price' => 165.00, 'total_paid' => 84788.00, 'charges' => 2288.00],
            ['date' => '2024-09-05', 'ticker' => 'NICO', 'shares' => 110, 'price' => 1050.00, 'total_paid' => 118013.00, 'charges' => 2513.00],
            ['date' => '2024-09-18', 'ticker' => 'VODA', 'shares' => 300, 'price' => 890.00, 'total_paid' => 273405.00, 'charges' => 6405.00],
            ['date' => '2024-10-03', 'ticker' => 'TBL', 'shares' => 45, 'price' => 4350.00, 'total_paid' => 200588.00, 'charges' => 4838.00],
            ['date' => '2024-10-22', 'ticker' => 'NMB', 'shares' => 85, 'price' => 6100.00, 'total_paid' => 531685.00, 'charges' => 13185.00],
            ['date' => '2024-11-08', 'ticker' => 'CRDB', 'shares' => 280, 'price' => 980.00, 'total_paid' => 281792.00, 'charges' => 7352.00],
            ['date' => '2024-11-25', 'ticker' => 'TPCC', 'shares' => 160, 'price' => 1320.00, 'total_paid' => 216864.00, 'charges' => 5664.00],
            ['date' => '2024-12-10', 'ticker' => 'TCC', 'shares' => 65, 'price' => 2950.00, 'total_paid' => 196588.00, 'charges' => 4713.00],
            ['date' => '2025-01-12', 'ticker' => 'DSE', 'shares' => 95, 'price' => 3280.00, 'total_paid' => 319824.00, 'charges' => 8064.00],
            ['date' => '2025-02-28', 'ticker' => 'SWIS', 'shares' => 140, 'price' => 1750.00, 'total_paid' => 251175.00, 'charges' => 6175.00],
        ];

        foreach ($transactions as $transactionData) {
            $ticker = Ticker::where('symbol', $transactionData['ticker'])->first();
            
            if ($ticker) {
                Transaction::create([
                    'user_id' => $user->id,
                    'ticker_id' => $ticker->id,
                    'transaction_date' => $transactionData['date'],
                    'shares_bought' => $transactionData['shares'],
                    'price_per_share' => $transactionData['price'],
                    'total_amount_paid' => $transactionData['total_paid'],
                    'total_charges' => $transactionData['charges'],
                ]);
            }
        }
        
        $this->command->info('Created ' . count($transactions) . ' transactions for test user.');
    }
}
