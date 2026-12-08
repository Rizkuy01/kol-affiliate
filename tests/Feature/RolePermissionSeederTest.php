<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_role_can_mark_payments_but_cannot_create_them(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $financeUser = User::factory()->create();
        $financeUser->assignRole('finance');

        $this->assertTrue($financeUser->hasPermissionTo('payments.mark_paid'));
        $this->assertFalse($financeUser->hasPermissionTo('payments.create'));
    }
}
