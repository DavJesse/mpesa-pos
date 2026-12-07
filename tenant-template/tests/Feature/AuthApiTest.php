<?php

namespace Tests\Feature;

use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\User;
use App\Modules\Branches\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected User $teller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'name' => 'Kilimani Branch',
            'location' => 'Nairobi Kilimani',
        ]);

        $tellerRole = Role::firstOrCreate(['name' => 'teller', 'level' => 10]);

        $this->teller = User::create([
            'branch_id' => $this->branch->id,
            'role_id' => $tellerRole->id,
            'name' => 'Teller Jane',
            'email' => 'jane@example.com',
            'password' => Hash::make('secret123'),
            'pos_pin' => Hash::make('4821'),
        ]);
    }

    public function test_ping_returns_ok()
    {
        $this->getJson('/api/v1/ping')
            ->assertStatus(200)
            ->assertJson(['ok' => true]);
    }

    public function test_user_can_login_with_email_and_password()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'role', 'branch'],
            ])
            ->assertJsonPath('user.role.name', 'teller')
            ->assertJsonPath('user.branch.id', $this->branch->id);
    }

    public function test_login_rejects_invalid_password()
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_user_can_login_with_pos_pin()
    {
        $response = $this->postJson('/api/v1/auth/pin-login', [
            'user_id' => $this->teller->id,
            'pos_pin' => '4821',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['token', 'user'])
            ->assertJsonPath('user.id', $this->teller->id);
    }

    public function test_pin_login_rejects_invalid_pin()
    {
        $this->postJson('/api/v1/auth/pin-login', [
            'user_id' => $this->teller->id,
            'pos_pin' => '9999',
        ])->assertStatus(401);
    }

    public function test_authenticated_user_endpoint_loads_role_and_branch_and_logout_revokes_token()
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'secret123',
        ]);

        $token = $login->json('token');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/user')
            ->assertStatus(200)
            ->assertJsonPath('role.name', 'teller')
            ->assertJsonPath('branch.name', 'Kilimani Branch');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_unauthenticated_requests_to_user_and_logout_return_401()
    {
        $this->getJson('/api/user')->assertStatus(401);
        $this->getJson('/api/v1/user')->assertStatus(401);
        $this->postJson('/api/v1/auth/logout')->assertStatus(401);
    }

    public function test_unversioned_user_endpoint_also_loads_role_and_branch()
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'secret123',
            'device_name' => 'android-pos-01',
        ]);

        $token = $login->json('token');

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $this->teller->id,
            'name' => 'android-pos-01',
        ]);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/user')
            ->assertStatus(200)
            ->assertJsonPath('role.name', 'teller')
            ->assertJsonPath('branch.name', 'Kilimani Branch');
    }

    public function test_login_rejects_unknown_email_and_validates_payload()
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'nobody@example.com',
            'password' => 'secret123',
        ])->assertStatus(401);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'not-an-email',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_user_can_login_with_email_and_pos_pin()
    {
        $this->postJson('/api/v1/auth/pin-login', [
            'email' => 'jane@example.com',
            'pos_pin' => '4821',
        ])->assertStatus(200)
            ->assertJsonPath('user.id', $this->teller->id);
    }

    public function test_pin_login_rejects_user_without_pin_and_invalid_pin_formats()
    {
        $this->teller->update(['pos_pin' => null]);

        $this->postJson('/api/v1/auth/pin-login', [
            'user_id' => $this->teller->id,
            'pos_pin' => '4821',
        ])->assertStatus(401);

        $this->postJson('/api/v1/auth/pin-login', [
            'pos_pin' => 'ab',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['user_id', 'email', 'pos_pin']);
    }

    public function test_logout_only_revokes_the_current_access_token()
    {
        $tokenA = $this->teller->createToken('device-a')->plainTextToken;
        $this->teller->createToken('device-b');

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->withHeader('Authorization', 'Bearer ' . $tokenA)
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200);

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'device-b']);
    }

    public function test_auth_endpoints_are_rate_limited()
    {
        $ip = ['REMOTE_ADDR' => '10.20.30.40'];

        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables($ip)->postJson('/api/v1/auth/pin-login', [
                'user_id' => $this->teller->id,
                'pos_pin' => '0000',
            ])->assertStatus(401);
        }

        $this->withServerVariables($ip)->postJson('/api/v1/auth/pin-login', [
            'user_id' => $this->teller->id,
            'pos_pin' => '0000',
        ])->assertStatus(429);
    }

    public function test_api_sanitizes_database_and_unexpected_server_errors_even_when_debug_is_enabled()
    {
        config(['app.debug' => true]);

        \Illuminate\Support\Facades\Route::get('/api/v1/_test-db-error', function () {
            \Illuminate\Support\Facades\DB::select('SELECT * FROM non_existent_table_xyz');
        });

        $response = $this->getJson('/api/v1/_test-db-error');

        $response->assertStatus(500)
            ->assertExactJson([
                'message' => 'A server error occurred. Please try again.',
            ]);

        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
        $this->assertStringNotContainsString('non_existent_table_xyz', $response->getContent());
    }
}
