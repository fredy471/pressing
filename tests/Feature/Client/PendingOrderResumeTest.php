<?php

namespace Tests\Feature\Client;

use App\Models\ClothesType;
use App\Models\PendingOrder;
use App\Models\Service;
use App\Models\ServiceClothesPrice;
use App\Models\User;
use App\Services\FedaPayService;
use Database\Seeders\RoleSeeder;
use FedaPay\Error\ApiConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

class PendingOrderResumeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_order_is_restored_after_login(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->client()->create();
        $service = Service::factory()->create();
        $clothesType = ClothesType::factory()->create();

        ServiceClothesPrice::create([
            'service_id' => $service->id,
            'clothes_type_id' => $clothesType->id,
            'price' => 2500,
        ]);

        $this->post(route('client.orders.store'), [
            'delivery_mode' => 'depot_physique',
            'items' => [[
                'service_id' => $service->id,
                'clothes_type_id' => $clothesType->id,
                'quantity' => 2,
            ]],
        ])->assertRedirect(route('login'))
            ->assertSessionHas('pending_order');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('client.orders.resume'));

        $this->get(route('client.orders.resume'))
            ->assertRedirect(route('client.orders.pending'))
            ->assertSessionMissing('pending_order');

        $this->assertDatabaseHas('pending_orders', [
            'user_id' => $user->id,
            'total_amount' => 5000,
        ]);
    }

    public function test_order_data_remains_in_session_if_restoring_fails(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->client()->create();
        $service = Service::factory()->create();
        $clothesType = ClothesType::factory()->create();
        $orderData = [
            'delivery_mode' => 'depot_physique',
            'items' => [[
                'service_id' => $service->id,
                'clothes_type_id' => $clothesType->id,
                'quantity' => 1,
            ]],
        ];

        $response = $this->actingAs($user)
            ->withSession(['pending_order' => $orderData])
            ->from('/login')
            ->get(route('client.orders.resume'));

        $response->assertSessionHasErrors('items')
            ->assertSessionHas('pending_order', $orderData);
        $this->assertSame(0, PendingOrder::count());
    }

    public function test_fedapay_authentication_error_keeps_pending_order_and_returns_user_to_summary(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->client()->create();
        $service = Service::factory()->create();
        $clothesType = ClothesType::factory()->create();

        ServiceClothesPrice::create([
            'service_id' => $service->id,
            'clothes_type_id' => $clothesType->id,
            'price' => 2500,
        ]);

        $pendingOrder = PendingOrder::create([
            'reference' => (string) Str::uuid(),
            'user_id' => $user->id,
            'payload' => [
                'delivery_mode' => 'depot_physique',
                'items' => [[
                    'service_id' => $service->id,
                    'clothes_type_id' => $clothesType->id,
                    'quantity' => 1,
                ]],
            ],
            'total_amount' => 2500,
            'status' => 'en_attente',
        ]);

        $this->mock(FedaPayService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('initiatePayment')
                ->once()
                ->andThrow(new ApiConnection('Erreur d’authentification.', 401));
        });

        $this->actingAs($user)
            ->post(route('client.payments.initiate', $pendingOrder->reference))
            ->assertRedirect(route('client.orders.pending'))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseHas('pending_orders', [
            'id' => $pendingOrder->id,
            'status' => 'en_attente',
            'fedapay_transaction_id' => null,
        ]);
    }
}
