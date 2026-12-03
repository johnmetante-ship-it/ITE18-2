<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\MarketplaceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function authenticatedUser(): array
    {
        $user = User::factory()->create([
            'email' => 'review@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $plainToken = 'test-token-'.$user->id;
        $user->update(['api_token' => hash('sha256', $plainToken)]);

        return [$user, $plainToken];
    }

    public function test_user_can_register_and_access_profile(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'new@example.com',
            'password' => 'secret123',
            'phone' => '09170000000',
            'address' => 'Butuan City',
            'accountType' => 'Personal',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'new@example.com')
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'token']]);

        $token = $response->json('user.token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'new@example.com');
    }

    public function test_cart_rejects_out_of_stock_items(): void
    {
        [, $token] = $this->authenticatedUser();

        $item = MarketplaceItem::create([
            'name' => 'Test Product',
            'category' => 'Produce',
            'price' => 100,
            'stock' => 0,
            'description' => 'Test description',
        ]);

        $this->withToken($token)
            ->putJson('/api/cart', [
                'itemId' => 'm'.$item->id,
                'quantity' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This item is out of stock.');
    }

    public function test_cart_quantity_is_limited_by_available_stock(): void
    {
        [, $token] = $this->authenticatedUser();

        $item = MarketplaceItem::create([
            'name' => 'Limited Product',
            'category' => 'Produce',
            'price' => 100,
            'stock' => 2,
            'description' => 'Test description',
        ]);

        $this->withToken($token)
            ->putJson('/api/cart', [
                'itemId' => 'm'.$item->id,
                'quantity' => 5,
            ])
            ->assertOk()
            ->assertJsonFragment(['quantity' => 2]);
    }

    public function test_past_booking_dates_are_rejected(): void
    {
        [, $token] = $this->authenticatedUser();

        $destination = Destination::create([
            'name' => 'Test Destination',
            'category' => 'Nature',
            'overview' => 'Test overview',
            'price' => 100,
        ]);

        $this->withToken($token)
            ->postJson('/api/bookings', [
                'destinationId' => $destination->id,
                'date' => now()->subDay()->toDateString(),
                'guests' => '2 guests',
                'activity' => 'Nature walk',
                'name' => 'Test Guest',
                'email' => 'guest@example.com',
            ])
            ->assertStatus(422);
    }

    public function test_marketplace_is_public_but_cart_requires_authentication(): void
    {
        MarketplaceItem::create([
            'name' => 'Public Product',
            'category' => 'Crafts',
            'price' => 250,
            'stock' => 3,
            'description' => 'Public item',
        ]);

        $this->getJson('/api/marketplace')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Public Product']);

        $this->getJson('/api/cart')
            ->assertUnauthorized();
    }
}
