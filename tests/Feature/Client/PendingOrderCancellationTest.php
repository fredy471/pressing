<?php

namespace Tests\Feature\Client;

use App\Models\PendingOrder;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PendingOrderCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_cancel_pending_order_before_payment_is_started(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->client()->create();
        $pendingOrder = $this->createPendingOrder($user);

        $this->actingAs($user)
            ->post(route('client.orders.cancel-pending', $pendingOrder->reference))
            ->assertRedirect(route('client.orders.create'));

        $this->assertDatabaseHas('pending_orders', [
            'id' => $pendingOrder->id,
            'status' => 'annulee',
            'fedapay_transaction_id' => null,
        ]);
    }

    public function test_client_cannot_cancel_order_after_payment_transaction_is_started(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->client()->create();
        $pendingOrder = $this->createPendingOrder($user, 'transaction-123');

        $this->actingAs($user)
            ->post(route('client.orders.cancel-pending', $pendingOrder->reference))
            ->assertRedirect(route('client.orders.pending'))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseHas('pending_orders', [
            'id' => $pendingOrder->id,
            'status' => 'en_attente',
            'fedapay_transaction_id' => 'transaction-123',
        ]);
    }

    private function createPendingOrder(User $user, ?string $transactionId = null): PendingOrder
    {
        return PendingOrder::create([
            'reference' => (string) Str::uuid(),
            'user_id' => $user->id,
            'payload' => ['delivery_mode' => 'depot_physique', 'items' => []],
            'total_amount' => 1000,
            'fedapay_transaction_id' => $transactionId,
            'status' => 'en_attente',
        ]);
    }
}
