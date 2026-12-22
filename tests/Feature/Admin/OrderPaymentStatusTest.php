<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PendingOrder;
use App\Models\User;
use App\Services\PaymentConfirmationService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

class OrderPaymentStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_order_detail_shows_the_saved_payment_status_and_amount(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $client = User::factory()->client()->create();
        $order = Order::factory()->create(['user_id' => $client->id]);

        Payment::create([
            'order_id' => $order->id,
            'amount' => 15000,
            'currency' => 'XOF',
            'method' => 'mobile_money',
            'provider_reference' => 'fedapay-test-payment',
            'status' => 'reussi',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Réussi')
            ->assertSee('15 000 F');
    }

    public function test_payment_status_polling_syncs_with_fedapay_when_webhook_is_missing(): void
    {
        $this->seed(RoleSeeder::class);
        $client = User::factory()->client()->create();
        $pendingOrder = PendingOrder::create([
            'reference' => (string) Str::uuid(),
            'user_id' => $client->id,
            'payload' => ['delivery_mode' => 'depot_physique', 'items' => []],
            'total_amount' => 5000,
            'fedapay_transaction_id' => 'transaction-test-123',
            'status' => 'en_attente',
        ]);

        $this->mock(PaymentConfirmationService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('syncFromFedapay')
                ->once()
                ->andReturnUsing(function (PendingOrder $pendingOrder): PendingOrder {
                    $pendingOrder->status = 'confirmed';
                    $pendingOrder->order_id = 123;

                    return $pendingOrder;
                });
        });

        $this->actingAs($client)
            ->get(route('client.payments.status', $pendingOrder->reference))
            ->assertOk()
            ->assertJsonPath('status', 'confirmed')
            ->assertJsonPath('redirect_url', route('client.orders.show', 123));
    }
}
