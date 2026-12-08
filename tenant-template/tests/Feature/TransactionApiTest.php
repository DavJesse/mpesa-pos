<?php

namespace Tests\Feature;

use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\User;
use App\Modules\Branches\Models\Branch;
use App\Modules\Contacts\Models\Contact;
use App\Modules\Mpesa\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchA;
    protected Branch $branchB;
    protected User $admin;
    protected User $tellerA;
    protected Contact $contact;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branchA = Branch::create(['name' => 'Kilimani', 'location' => 'Nairobi']);
        $this->branchB = Branch::create(['name' => 'Westlands', 'location' => 'Nairobi']);

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'level' => 100]);
        $tellerRole = Role::firstOrCreate(['name' => 'teller', 'level' => 10]);

        $this->admin = User::create([
            'branch_id' => $this->branchA->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin Boss',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->tellerA = User::create([
            'branch_id' => $this->branchA->id,
            'role_id' => $tellerRole->id,
            'name' => 'Teller A',
            'email' => 'teller@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->contact = Contact::create([
            'name' => 'Alice Maina',
            'phone_number' => '254712345678',
        ]);

        Transaction::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->tellerA->id,
            'contact_id' => $this->contact->id,
            'amount' => 1500.00,
            'payment_method' => 'mpesa',
            'status' => 'success',
            'mpesa_receipt_number' => 'QLK111AAA',
            'mpesa_checkout_request_id' => 'ws_CO_A_1',
        ]);

        Transaction::create([
            'branch_id' => $this->branchB->id,
            'user_id' => $this->admin->id,
            'contact_id' => $this->contact->id,
            'amount' => 500.00,
            'payment_method' => 'mpesa',
            'status' => 'failed',
            'mpesa_checkout_request_id' => 'ws_CO_B_1',
        ]);
    }

    public function test_teller_only_sees_their_own_branch_transactions()
    {
        Sanctum::actingAs($this->tellerA);

        $response = $this->getJson('/api/v1/transactions');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.branch_id', $this->branchA->id)
            ->assertJsonPath('data.0.contact.phone_number', '254712345678');
    }

    public function test_admin_can_filter_transactions_by_branch_status_and_search()
    {
        Sanctum::actingAs($this->admin);

        // Sees all 2 unfiltered
        $this->getJson('/api/v1/transactions')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        // Filter by branchB
        $this->getJson('/api/v1/transactions?branch_id=' . $this->branchB->id)
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'failed');

        // Search by receipt number
        $this->getJson('/api/v1/transactions?search=QLK111AAA')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.mpesa_receipt_number', 'QLK111AAA');
    }

    public function test_teller_cannot_export_transactions_csv()
    {
        Sanctum::actingAs($this->tellerA);

        $this->getJson('/api/v1/transactions/export')
            ->assertStatus(403);
    }

    public function test_admin_can_export_filtered_transactions_to_csv()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->get('/api/v1/transactions/export?status=success');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('QLK111AAA', $content);
        $this->assertStringContainsString('Alice Maina', $content);
        $this->assertStringNotContainsString('ws_CO_B_1', $content);
    }

    public function test_unauthenticated_requests_to_transactions_and_export_return_401()
    {
        $this->getJson('/api/transactions')->assertStatus(401);
        $this->getJson('/api/v1/transactions')->assertStatus(401);
        $this->getJson('/api/v1/transactions/export')->assertStatus(401);
    }

    public function test_non_admin_cannot_bypass_branch_scope_and_manager_is_blocked_from_export()
    {
        $managerRole = Role::firstOrCreate(['name' => 'manager', 'level' => 50]);
        $managerA = User::create([
            'branch_id' => $this->branchA->id,
            'role_id' => $managerRole->id,
            'name' => 'Manager A',
            'email' => 'manager@example.com',
            'password' => bcrypt('password'),
        ]);

        // Teller passing branchB's ID still only sees branchA
        Sanctum::actingAs($this->tellerA);
        $this->getJson('/api/v1/transactions?branch_id=' . $this->branchB->id)
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.branch_id', $this->branchA->id);

        // Unversioned /api/transactions alias also enforces BranchScope
        $this->getJson('/api/transactions')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        // Manager sees only their branch and cannot export
        Sanctum::actingAs($managerA);
        $this->getJson('/api/v1/transactions')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.branch_id', $this->branchA->id);

        $this->getJson('/api/v1/transactions/export')->assertStatus(403);
    }

    public function test_admin_can_search_by_contact_name_phone_checkout_id_and_filter_by_date_range()
    {
        Sanctum::actingAs($this->admin);

        $otherContact = Contact::create([
            'name' => 'David Kiprop',
            'phone_number' => '254799887766',
        ]);

        $oldTx = Transaction::create([
            'branch_id' => $this->branchA->id,
            'user_id' => $this->tellerA->id,
            'contact_id' => $otherContact->id,
            'amount' => 900.00,
            'payment_method' => 'mpesa',
            'status' => 'pending',
            'mpesa_checkout_request_id' => 'ws_CO_OLD_999',
        ]);
        $oldTx->created_at = now()->subDays(10);
        $oldTx->save();

        // Search by contact name
        $this->getJson('/api/v1/transactions?search=David')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $oldTx->id);

        // Search by contact phone
        $this->getJson('/api/v1/transactions?search=799887766')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $oldTx->id);

        // Search by checkout request ID
        $this->getJson('/api/v1/transactions?search=ws_CO_B_1')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.branch_id', $this->branchB->id);

        // Date range filter (only today's 2 transactions, excluding 10-day-old tx)
        $today = now()->toDateString();
        $this->getJson("/api/v1/transactions?from={$today}&to={$today}")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        // Custom per_page
        $this->getJson('/api/v1/transactions?per_page=1')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('per_page', 1);
    }

    public function test_index_and_export_validate_query_parameters()
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/transactions?status=invalid&branch_id=not-a-uuid&from=bad-date&per_page=500')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status', 'branch_id', 'from', 'per_page']);

        $this->getJson('/api/v1/transactions/export?status=invalid&to=not-a-date')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status', 'to']);
    }

    public function test_csv_export_includes_utf8_bom_headers_and_respects_branch_filter()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->get('/api/v1/transactions/export?branch_id=' . $this->branchB->id);

        $response->assertStatus(200);
        $content = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('"Transaction ID","Created At"', str_replace('Transaction ID,Created At', '"Transaction ID","Created At"', $content));
        $this->assertStringContainsString('Westlands', $content);
        $this->assertStringNotContainsString('QLK111AAA', $content);
    }

    public function test_transactions_index_returns_branch_scoped_summary_and_supports_local_phone_search()
    {
        // Teller A sees only branchA summary (1 success = 1500.0, 0 pending, 0 failed)
        Sanctum::actingAs($this->tellerA);
        $tellerRes = $this->getJson('/api/v1/transactions');
        $tellerRes->assertStatus(200);

        $tellerSummary = $tellerRes->json('summary');
        $this->assertEquals(1500.0, (float) $tellerSummary['total_collected']);
        $this->assertEquals(1, (int) $tellerSummary['confirmed_count']);
        $this->assertEquals(0, (int) $tellerSummary['pending_count']);
        $this->assertEquals(0, (int) $tellerSummary['failed_count']);

        // Admin sees all branches summary (1 success = 1500.0, 0 pending, 1 failed)
        Sanctum::actingAs($this->admin);
        $adminRes = $this->getJson('/api/v1/transactions');
        $adminRes->assertStatus(200);

        $adminSummary = $adminRes->json('summary');
        $this->assertEquals(1500.0, (float) $adminSummary['total_collected']);
        $this->assertEquals(1, (int) $adminSummary['confirmed_count']);
        $this->assertEquals(0, (int) $adminSummary['pending_count']);
        $this->assertEquals(1, (int) $adminSummary['failed_count']);

        // Local-format Kenyan phone search matches stored 254712345678
        $this->getJson('/api/v1/transactions?search=0712')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }
}
