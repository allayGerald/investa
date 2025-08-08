<?php

namespace Database\Seeders;

use App\Models\Ticker;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the test user
        $user = User::where('email', 'test@example.com')->first();
        
        if (!$user) {
            $this->command->error('Test user not found. Please run the main DatabaseSeeder first.');
            return;
        }

        // Real transaction data from Excel spreadsheet
        $transactions = [
            // CRDB transactions
            ['date' => '3/10/2022', 'ticker' => 'CRDB', 'shares' => 50, 'price' => 350.00, 'total_paid' => 17916.00, 'charges' => 416.00],
            ['date' => '4/9/2025', 'ticker' => 'CRDB', 'shares' => 149, 'price' => 790.00, 'total_paid' => 120549.00, 'charges' => 2839.00],
            ['date' => '5/6/2025', 'ticker' => 'CRDB', 'shares' => 500, 'price' => 860.00, 'total_paid' => 440220.00, 'charges' => 10220.00],
            ['date' => '5/26/2025', 'ticker' => 'CRDB', 'shares' => 496, 'price' => 790.00, 'total_paid' => 401831.00, 'charges' => 9991.00],
            ['date' => '6/12/2025', 'ticker' => 'CRDB', 'shares' => 546, 'price' => 790.00, 'total_paid' => 442011.00, 'charges' => 10671.00],
            ['date' => '6/12/2025', 'ticker' => 'DSE', 'shares' => 50, 'price' => 2750.00, 'total_paid' => 140769.00, 'charges' => 3269.00],
            ['date' => '7/23/2025', 'ticker' => 'CRDB', 'shares' => 50, 'price' => 790.00, 'total_paid' => 40438.00, 'charges' => 938.00],
            ['date' => '7/23/2025', 'ticker' => 'CRDB', 'shares' => 2970, 'price' => 1000.00, 'total_paid' => 3041339.00, 'charges' => 71339.00],
            ['date' => '7/23/2025', 'ticker' => 'NICO', 'shares' => 100, 'price' => 920.00, 'total_paid' => 94187.00, 'charges' => 2187.00],
            ['date' => '7/23/2025', 'ticker' => 'DCB', 'shares' => 1000, 'price' => 140.00, 'total_paid' => 143327.00, 'charges' => 3327.00],
            ['date' => '7/30/2025', 'ticker' => 'CRDB', 'shares' => 59, 'price' => 800.00, 'total_paid' => 48526.00, 'charges' => 1326.00],
            ['date' => '7/15/2025', 'ticker' => 'CRDB', 'shares' => 100, 'price' => 990.00, 'total_paid' => 101379.00, 'charges' => 2379.00],
            ['date' => '7/22/2025', 'ticker' => 'CRDB', 'shares' => 100, 'price' => 1000.00, 'total_paid' => 102402.00, 'charges' => 2402.00],
            ['date' => '7/24/2025', 'ticker' => 'CRDB', 'shares' => 495, 'price' => 1000.00, 'total_paid' => 506890.00, 'charges' => 11890.00],
            ['date' => '8/1/2025', 'ticker' => 'CRDB', 'shares' => 68679, 'price' => 1100.00, 'total_paid' => 76995828.46, 'charges' => 1448928.46],
            ['date' => '8/5/2025', 'ticker' => 'CRDB', 'shares' => 8000, 'price' => 1220.00, 'total_paid' => 9994435.20, 'charges' => 234435.20],
            ['date' => '6/6/2025', 'ticker' => 'DSE', 'shares' => 100, 'price' => 3240.00, 'total_paid' => 331701.00, 'charges' => 7701.00],
            ['date' => '6/6/2025', 'ticker' => 'NMB', 'shares' => 19, 'price' => 6430.00, 'total_paid' => 131453.00, 'charges' => 9283.00],
            ['date' => '6/9/2025', 'ticker' => 'DSE', 'shares' => 100, 'price' => 2800.00, 'total_paid' => 286655.00, 'charges' => 6655.00],
            ['date' => '6/9/2025', 'ticker' => 'DSE', 'shares' => 100, 'price' => 2780.00, 'total_paid' => 284608.00, 'charges' => 6608.00],
            ['date' => '6/13/2025', 'ticker' => 'NICO', 'shares' => 90, 'price' => 960.00, 'total_paid' => 89581.00, 'charges' => 3181.00],
            ['date' => '6/13/2025', 'ticker' => 'NICO', 'shares' => 137, 'price' => 960.00, 'total_paid' => 135137.00, 'charges' => 3617.00],
            ['date' => '7/14/2025', 'ticker' => 'DCB', 'shares' => 1000, 'price' => 140.00, 'total_paid' => 143362.00, 'charges' => 3362.00],
        ];

        foreach ($transactions as $transactionData) {
            // Parse the date from M/D/YYYY format
            $dateParts = explode('/', $transactionData['date']);
            $month = str_pad($dateParts[0], 2, '0', STR_PAD_LEFT);
            $day = str_pad($dateParts[1], 2, '0', STR_PAD_LEFT);
            $year = $dateParts[2];
            $formattedDate = "$year-$month-$day";
            
            // Find the ticker
            $ticker = Ticker::where('symbol', $transactionData['ticker'])->first();
            
            if ($ticker) {
                Transaction::create([
                    'user_id' => $user->id,
                    'ticker_id' => $ticker->id,
                    'transaction_date' => $formattedDate,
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
