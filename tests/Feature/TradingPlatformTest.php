<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TradingPlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_order_can_be_placed_and_is_listed_on_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create());
        $asset = $this->createAsset();

        $this->get(route('trading.dashboard'))
            ->assertOk()
            ->assertSee('You have not placed any orders yet.')
            ->assertSee(route('trading.orders.store'));

        $this->followingRedirects()
            ->post(route('trading.orders.store'), $this->orderData($asset))
            ->assertOk()
            ->assertSee('Order created successfully.')
            ->assertSee('0.5000');

        $this->assertDatabaseHas('orders', [
            'asset_id' => $asset->id,
            'type' => 'buy',
            'status' => 'pending',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidOrders')]
    public function test_an_invalid_order_is_rejected(array $overrides, string $field): void
    {
        $asset = $this->createAsset();

        $this->actingAs(User::factory()->create())
            ->post(route('trading.orders.store'), [...$this->orderData($asset), ...$overrides])
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidOrders(): array
    {
        return [
            'unknown asset' => [['asset_id' => 999], 'asset_id'],
            'unknown type' => [['type' => 'hold'], 'type'],
            'zero quantity' => [['quantity' => '0'], 'quantity'],
            'quantity too precise to store' => [['quantity' => '0.00001'], 'quantity'],
            'negative price' => [['price' => '-1'], 'price'],
        ];
    }

    public function test_the_dashboard_works_before_any_asset_exists(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('trading.dashboard'))
            ->assertOk()
            ->assertSee('No active assets are available for trading yet.');
    }

    public function test_a_page_can_be_scraped(): void
    {
        Http::fake(['https://example.com/*' => Http::response('<title>Bourse</title>')]);

        $this->postJson(route('market.scrape'), ['url' => 'https://example.com/page'])
            ->assertOk()
            ->assertJson(['success' => true, 'title' => 'Bourse']);
    }

    public function test_casablanca_prices_are_scraped_and_stored(): void
    {
        $asset = Asset::create(['symbol' => 'BCP', 'name' => 'BCP', 'exchange' => 'Casablanca']);

        Http::fake(['https://www.casablanca-bourse.com/*' => Http::response(
            '<ul><li><span class="ticker">BCP</span><span class="stockprice">1 251,50</span>'
            .'<div class="stockpricevar decrease">2,00</div></li></ul>'
        )]);

        $this->artisan('market:sync-casablanca')->assertSuccessful();

        $price = $asset->prices()->sole();
        $this->assertEquals(1251.50, $price->price);
        $this->assertEquals(-2.00, $price->variation_percent);
        $this->assertEquals(-25.54, $price->variation);
    }

    public function test_a_failed_scrape_is_reported(): void
    {
        Http::fake(['https://example.com/*' => Http::response('', 503)]);

        $this->postJson(route('market.scrape'), ['url' => 'https://example.com/page'])
            ->assertServerError()
            ->assertJson(['success' => false]);
    }

    private function createAsset(): Asset
    {
        return Asset::create([
            'symbol' => 'BTCUSDT',
            'name' => 'Bitcoin',
            'exchange' => 'Binance',
            'sector' => 'Cryptocurrency',
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function orderData(Asset $asset): array
    {
        return [
            'asset_id' => $asset->id,
            'type' => 'buy',
            'quantity' => '0.5',
            'price' => '65000.25',
        ];
    }
}
