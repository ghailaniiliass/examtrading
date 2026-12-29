<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivateWalletTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_is_only_available_to_an_authenticated_client(): void
    {
        $this->get(route('wallet.show'))->assertRedirect(route('login'));

        $response = $this->post(route('register.store'), [
            'name' => 'First Client',
            'email' => 'first@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ]);

        $response->assertRedirect(route('wallet.show'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('wallets', [
            'user_id' => auth()->id(),
            'balance' => '0.00',
            'currency' => 'MAD',
        ]);
    }

    public function test_a_client_cannot_see_another_clients_wallet_balance(): void
    {
        $client = User::factory()->create();
        $client->wallet()->create([
            'balance' => 1350.50,
            'currency' => 'MAD',
        ]);
        $otherClient = User::factory()->create();
        $otherClient->wallet()->create([
            'balance' => 9876.54,
            'currency' => 'MAD',
        ]);

        $this->actingAs($client)
            ->get(route('wallet.show'))
            ->assertOk()
            ->assertSee('1,350.50')
            ->assertDontSee('9,876.54');
    }

    public function test_order_submission_requires_sign_in_and_assigns_the_client(): void
    {
        $asset = Asset::create([
            'symbol' => 'TEST',
            'name' => 'Test Asset',
        ]);
        $client = User::factory()->create();
        $orderData = [
            'asset_id' => $asset->id,
            'type' => 'buy',
            'quantity' => 1.1111,
            'price' => 10,
        ];

        $this->post(route('trading.orders.store'), $orderData)
            ->assertRedirect(route('login'));

        $this->actingAs($client)
            ->post(route('trading.orders.store'), $orderData)
            ->assertRedirect(route('trading.dashboard'));

        $this->post(route('trading.orders.store'), [
            ...$orderData,
            'type' => 'sell',
        ])->assertRedirect(route('trading.dashboard'));

        $this->assertDatabaseHas('orders', [
            'user_id' => $client->id,
            'asset_id' => $asset->id,
            'quantity' => '1.1111',
            'type' => 'buy',
        ]);
        $this->assertDatabaseHas('orders', [
            'user_id' => $client->id,
            'asset_id' => $asset->id,
            'quantity' => '1.1111',
            'type' => 'sell',
        ]);
    }

    public function test_order_history_only_displays_the_signed_in_clients_orders(): void
    {
        $asset = Asset::create([
            'symbol' => 'TEST',
            'name' => 'Test Asset',
        ]);
        $client = User::factory()->create();
        $otherClient = User::factory()->create();

        Order::create([
            'user_id' => $client->id,
            'asset_id' => $asset->id,
            'type' => 'buy',
            'quantity' => 1.1111,
            'price' => 10,
        ]);
        Order::create([
            'user_id' => $otherClient->id,
            'asset_id' => $asset->id,
            'type' => 'sell',
            'quantity' => 8.8888,
            'price' => 20,
        ]);

        $this->actingAs($client)
            ->get(route('trading.dashboard'))
            ->assertOk()
            ->assertSee('Place an order')
            ->assertSee('value="buy"', false)
            ->assertSee('value="sell"', false)
            ->assertSee('1.1111')
            ->assertDontSee('>8.8888<', false);
    }
}
