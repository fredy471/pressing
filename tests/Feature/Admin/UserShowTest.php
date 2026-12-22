<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_detail_counts_orders_assigned_to_agent_by_status(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $agent = User::factory()->agent()->create();
        $client = User::factory()->client()->create();

        foreach (['recue', 'en_lavage', 'terminee', 'livree'] as $status) {
            Order::factory()->create([
                'user_id' => $client->id,
                'agent_id' => $agent->id,
                'status' => $status,
            ]);
        }

        Order::factory()->create([
            'user_id' => $client->id,
            'agent_id' => $agent->id,
            'status' => 'en_attente',
        ]);
        Order::factory()->create([
            'user_id' => $client->id,
            'status' => 'livree',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $agent))
            ->assertOk()
            ->assertViewHas('user', function (User $viewedUser): bool {
                return $viewedUser->orders_count === 0
                    && $viewedUser->treated_orders_count === 4
                    && $viewedUser->pending_orders_count === 1;
            });
    }

    public function test_admin_user_detail_counts_customer_orders_without_agent_counts(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $client = User::factory()->client()->create();
        $anotherClient = User::factory()->client()->create();

        Order::factory()->create(['user_id' => $client->id]);
        Order::factory()->create(['user_id' => $client->id]);
        Order::factory()->create(['user_id' => $anotherClient->id]);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $client))
            ->assertOk()
            ->assertViewHas('user', function (User $viewedUser): bool {
                return $viewedUser->orders_count === 2
                    && ! isset($viewedUser->treated_orders_count)
                    && ! isset($viewedUser->pending_orders_count);
            });
    }

    public function test_admin_user_detail_lists_only_the_selected_clients_orders(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $client = User::factory()->client()->create();
        $anotherClient = User::factory()->client()->create();
        $clientOrder = Order::factory()->create(['user_id' => $client->id]);
        $anotherClientsOrder = Order::factory()->create(['user_id' => $anotherClient->id]);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $client))
            ->assertOk()
            ->assertSee($clientOrder->tracking_code)
            ->assertSee(route('admin.orders.show', $clientOrder))
            ->assertSee('Voir')
            ->assertDontSee($anotherClientsOrder->tracking_code);
    }
}
