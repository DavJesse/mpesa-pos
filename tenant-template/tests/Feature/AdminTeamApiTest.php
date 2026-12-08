<?php

namespace Tests\Feature;

use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\User;
use App\Modules\Branches\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminTeamApiTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected User $admin;
    protected User $teller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create(['name' => 'HQ', 'location' => 'Nairobi']);
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'level' => 100]);
        $tellerRole = Role::firstOrCreate(['name' => 'teller', 'level' => 10]);

        $this->admin = User::create([
            'branch_id' => $this->branch->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin Boss',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->teller = User::create([
            'branch_id' => $this->branch->id,
            'role_id' => $tellerRole->id,
            'name' => 'Teller Jane',
            'email' => 'teller@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_unauthenticated_requests_are_rejected_on_admin_team_endpoints()
    {
        $this->getJson('/api/v1/admin/branches')->assertStatus(401);
        $this->postJson('/api/v1/admin/branches', [])->assertStatus(401);
        $this->putJson('/api/v1/admin/branches/' . $this->branch->id, [])->assertStatus(401);
        $this->deleteJson('/api/v1/admin/branches/' . $this->branch->id)->assertStatus(401);

        $this->getJson('/api/v1/admin/users')->assertStatus(401);
        $this->postJson('/api/v1/admin/users', [])->assertStatus(401);
        $this->putJson('/api/v1/admin/users/' . $this->teller->id, [])->assertStatus(401);
        $this->deleteJson('/api/v1/admin/users/' . $this->teller->id)->assertStatus(401);
    }

    public function test_non_admin_cannot_access_branch_or_user_management_endpoints()
    {
        $managerRole = Role::firstOrCreate(['name' => 'manager', 'level' => 50]);
        $manager = User::create([
            'branch_id' => $this->branch->id,
            'role_id' => $managerRole->id,
            'name' => 'Manager Bob',
            'email' => 'manager@example.com',
            'password' => bcrypt('password'),
        ]);

        foreach ([$this->teller, $manager] as $nonAdmin) {
            Sanctum::actingAs($nonAdmin);

            $this->getJson('/api/v1/admin/branches')->assertStatus(403);
            $this->postJson('/api/v1/admin/branches', ['name' => 'New'])->assertStatus(403);
            $this->putJson('/api/v1/admin/branches/' . $this->branch->id, ['name' => 'Edit'])->assertStatus(403);
            $this->deleteJson('/api/v1/admin/branches/' . $this->branch->id)->assertStatus(403);

            $this->getJson('/api/v1/admin/users')->assertStatus(403);
            $this->postJson('/api/v1/admin/users', [])->assertStatus(403);
            $this->putJson('/api/v1/admin/users/' . $this->teller->id, ['name' => 'Edit'])->assertStatus(403);
            $this->deleteJson('/api/v1/admin/users/' . $this->teller->id)->assertStatus(403);
        }
    }

    public function test_admin_can_list_search_and_fetch_all_branches_with_user_counts()
    {
        Sanctum::actingAs($this->admin);

        Branch::create(['name' => 'Westlands Express', 'location' => 'Westlands']);

        // Default paginated listing includes users_count (HQ has admin + teller = 2)
        // Cast to int because some DB drivers (e.g. Postgres/older PDO) return COUNT(*) as a string.
        $listResponse = $this->getJson('/api/v1/admin/branches');
        $listResponse->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $hq = collect($listResponse->json('data'))->firstWhere('id', $this->branch->id);
        $this->assertNotNull($hq);
        $this->assertEquals(2, (int) $hq['users_count']);

        // Search filter by name or location
        $this->getJson('/api/v1/admin/branches?search=Westlands')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Westlands Express');

        // Unpaginated ?all=1 mode for dropdowns
        $allResponse = $this->getJson('/api/v1/admin/branches?all=1');
        $allResponse->assertStatus(200)
            ->assertJsonCount(2, 'data');
        $this->assertArrayNotHasKey('current_page', $allResponse->json());
    }

    public function test_admin_can_crud_branches_and_cannot_delete_branch_with_users()
    {
        Sanctum::actingAs($this->admin);

        // Create branch with shortcode override
        $create = $this->postJson('/api/v1/admin/branches', [
            'name' => 'Mombasa Road',
            'location' => 'Nairobi',
            'mpesa_shortcode_override_nullable' => '600991',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('data.mpesa_shortcode_override_nullable', '600991');

        $newBranchId = $create->json('data.id');

        // Update
        $this->putJson('/api/v1/admin/branches/' . $newBranchId, [
            'name' => 'Mombasa Rd Express',
        ])->assertStatus(200)
            ->assertJsonPath('data.name', 'Mombasa Rd Express');

        // Cannot delete HQ branch that has assigned users
        $this->deleteJson('/api/v1/admin/branches/' . $this->branch->id)
            ->assertStatus(422);

        // Can delete empty branch and verify soft-delete
        $this->deleteJson('/api/v1/admin/branches/' . $newBranchId)
            ->assertStatus(200);

        $this->assertSoftDeleted('branches', ['id' => $newBranchId]);
    }

    public function test_branch_validation_rejects_missing_name_or_excessive_length()
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/admin/branches', [
            'location' => 'CBD',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name']);

        $this->postJson('/api/v1/admin/branches', [
            'name' => 'Valid Branch',
            'mpesa_shortcode_override_nullable' => str_repeat('1', 25),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['mpesa_shortcode_override_nullable']);
    }

    public function test_admin_can_crud_users_with_hashed_pos_pin_and_cannot_self_delete()
    {
        Sanctum::actingAs($this->admin);

        $create = $this->postJson('/api/v1/admin/users', [
            'name' => 'New Teller',
            'email' => 'newteller@example.com',
            'password' => 'secret123',
            'role' => 'teller',
            'branch_id' => $this->branch->id,
            'pos_pin' => '1234',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('data.role.name', 'teller')
            ->assertJsonPath('data.has_pos_pin', true);

        $this->assertArrayNotHasKey('pos_pin', $create->json('data'));

        $createdUser = User::where('email', 'newteller@example.com')->first();
        $this->assertTrue(Hash::check('1234', $createdUser->pos_pin));

        // Update role to manager
        $this->putJson('/api/v1/admin/users/' . $createdUser->id, [
            'role' => 'manager',
        ])->assertStatus(200)
            ->assertJsonPath('data.role.name', 'manager');

        // Self-delete blocked
        $this->deleteJson('/api/v1/admin/users/' . $this->admin->id)
            ->assertStatus(422);

        // Delete other user succeeds and revokes their Sanctum tokens
        $createdUser->createToken('pos-device');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->deleteJson('/api/v1/admin/users/' . $createdUser->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('users', ['id' => $createdUser->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_can_list_and_filter_users_by_branch_role_and_search()
    {
        Sanctum::actingAs($this->admin);

        $otherBranch = Branch::create(['name' => 'Kisumu Branch', 'location' => 'Kisumu']);
        $managerRole = Role::firstOrCreate(['name' => 'manager', 'level' => 50]);

        User::create([
            'branch_id' => $otherBranch->id,
            'role_id' => $managerRole->id,
            'name' => 'Kisumu Manager',
            'email' => 'kisumu@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->getJson('/api/v1/admin/users')
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/v1/admin/users?branch_id=' . $otherBranch->id)
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'kisumu@example.com');

        $this->getJson('/api/v1/admin/users?role=manager')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.role.name', 'manager');

        $this->getJson('/api/v1/admin/users?search=Jane')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'teller@example.com');
    }

    public function test_admin_can_update_user_password_branch_and_clear_pos_pin_while_keeping_same_email()
    {
        Sanctum::actingAs($this->admin);

        $newBranch = Branch::create(['name' => 'Eldoret Branch', 'location' => 'Eldoret']);
        $this->teller->update(['pos_pin' => Hash::make('4321')]);

        $response = $this->putJson('/api/v1/admin/users/' . $this->teller->id, [
            'email' => $this->teller->email, // Same email should pass unique rule
            'password' => 'newsecret99',
            'branch_id' => $newBranch->id,
            'pos_pin' => null, // Clear PIN
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.branch_id', $newBranch->id)
            ->assertJsonPath('data.has_pos_pin', false);

        $this->teller->refresh();
        $this->assertTrue(Hash::check('newsecret99', $this->teller->password));
        $this->assertNull($this->teller->pos_pin);
    }

    public function test_user_validation_rejects_duplicate_email_invalid_role_bad_branch_and_invalid_pin()
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Dup Email',
            'email' => 'teller@example.com',
            'password' => 'secret123',
            'role' => 'teller',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Bad Inputs',
            'email' => 'unique@example.com',
            'password' => 'secret123',
            'role' => 'superadmin',
            'branch_id' => '00000000-0000-0000-0000-000000000000',
            'pos_pin' => 'ab',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['role', 'branch_id', 'pos_pin']);
    }
}
