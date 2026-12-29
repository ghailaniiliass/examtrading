<?php

namespace Database\Seeders;

use App\Models\Asset;
use Illuminate\Database\Seeder;

class AssetSeeder extends Seeder
{
    /**
     * Casablanca names must match the names shown on casablanca-bourse.com,
     * because market:sync-casablanca finds each price by name.
     */
    public function run(): void
    {
        $assets = [
            ['ATW', 'ATTIJARIWAFA BANK', 'Casablanca', 'Banques'],
            ['IAM', 'ITISSALAT AL-MAGHRIB', 'Casablanca', 'Télécommunications'],
            ['BCP', 'BCP', 'Casablanca', 'Banques'],
            ['CSR', 'COSUMAR', 'Casablanca', 'Agroalimentaire'],
            ['MNG', 'MANAGEM', 'Casablanca', 'Mines'],
            ['HPS', 'HPS', 'Casablanca', "Technologies de l'information"],
            ['BTCUSDT', 'Bitcoin', 'Binance', 'Cryptocurrency'],
            ['ETHUSDT', 'Ethereum', 'Binance', 'Cryptocurrency'],
            ['BNBUSDT', 'BNB', 'Binance', 'Cryptocurrency'],
            ['SOLUSDT', 'Solana', 'Binance', 'Cryptocurrency'],
        ];

        foreach ($assets as [$symbol, $name, $exchange, $sector]) {
            Asset::updateOrCreate(
                ['symbol' => $symbol],
                ['name' => $name, 'exchange' => $exchange, 'sector' => $sector, 'is_active' => true]
            );
        }
    }
}
