<?php

namespace App\Console\Commands;

use App\Services\MarketDataService;
use Illuminate\Console\Command;

class SyncCasablancaPrices extends Command
{
    protected $signature = 'market:sync-casablanca';

    protected $description = 'Scrape share prices from the Casablanca Stock Exchange website';

    public function handle(MarketDataService $marketData): int
    {
        try {
            $results = $marketData->syncCasablancaAssets();
        } catch (\Throwable $exception) {
            $this->error('Synchronization error: '.$exception->getMessage());
            report($exception);

            return self::FAILURE;
        }

        $this->table(['Symbol', 'Status', 'Price (MAD)', 'Variation (%)'], array_map(fn (array $item) => [
            $item['symbol'],
            $item['success'] ? 'SUCCESS' : 'NOT FOUND',
            $item['price'] ?? '-',
            $item['variation_percent'] ?? '-',
        ], $results));

        return in_array(false, array_column($results, 'success'), true)
            ? self::FAILURE
            : self::SUCCESS;
    }
}
