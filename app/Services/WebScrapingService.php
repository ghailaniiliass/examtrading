<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;

class WebScrapingService
{
    /**
     * Read the quotes shown in the price ticker of the Casablanca Stock Exchange.
     *
     * @return array<string, array{price: float, variation: float, variation_percent: float}>
     */
    public function scrapeCasablancaQuotes(): array
    {
        $html = Http::timeout(60)
            ->withUserAgent('TradingPlatform/1.0')
            ->get('https://www.casablanca-bourse.com/')
            ->throw()
            ->body();

        $quotes = [];

        (new Crawler($html))->filter('li:has(.ticker)')->each(function (Crawler $item) use (&$quotes) {
            $price = $item->filter('.stockprice');
            $change = $item->filter('.stockpricevar');

            if ($price->count() === 0 || $change->count() === 0) {
                return;
            }

            $value = $this->parseNumber($price->text());
            $percent = $this->parseNumber($change->text());

            if ($value <= 0) {
                return;
            }

            // The site prints the variation without a sign; the CSS class carries it.
            if (str_contains($change->attr('class') ?? '', 'decrease')) {
                $percent = -abs($percent);
            }

            $quotes[$item->filter('.ticker')->text()] = [
                'price' => $value,
                'variation' => round($value - $value / (1 + $percent / 100), 2),
                'variation_percent' => $percent,
            ];
        });

        return $quotes;
    }

    private function parseNumber(string $text): float
    {
        return (float) str_replace(',', '.', preg_replace('/[^\d,\-]/u', '', $text));
    }

    public function scrape(string $url): array
    {
        try {

            $response = Http::timeout(60)
                ->withUserAgent('TradingPlatform/1.0')
                ->get($url)
                ->throw();

            $statusCode = $response->status();
            $html = $response->body();

            $crawler = new Crawler($html);

            $title = $crawler->filter('title')->count() > 0
                ? $crawler->filter('title')->text()
                : 'Titre introuvable';

            return [
                'success' => true,
                'http_code' => $statusCode,
                'url' => $url,
                'title' => $title,
                'html_length' => strlen($html),
                'message' => 'Scraping réussi',
            ];

        } catch (\Throwable $e) {

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'error_type' => get_class($e),
            ];
        }
    }
}
