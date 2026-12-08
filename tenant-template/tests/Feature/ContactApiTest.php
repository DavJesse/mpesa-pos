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

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $teller;

    protected function setUp(): void
    {
        parent::setUp();

        $branch = Branch::create(['name' => 'Main', 'location' => 'CBD']);
        $role = Role::firstOrCreate(['name' => 'teller', 'level' => 10]);

        $this->teller = User::create([
            'branch_id' => $branch->id,
            'role_id' => $role->id,
            'name' => 'Teller',
            'email' => 'teller@example.com',
            'password' => bcrypt('password'),
        ]);

        Sanctum::actingAs($this->teller);
    }

    public function test_can_create_contact_with_normalized_kenyan_phone()
    {
        $response = $this->postJson('/api/v1/contacts', [
            'name' => 'Grace Wanjiku',
            'phone_number' => '0722334455',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.phone_number', '254722334455');

        $this->assertDatabaseHas('contacts', [
            'name' => 'Grace Wanjiku',
            'phone_number' => '254722334455',
        ]);
    }

    public function test_rejects_duplicate_or_invalid_phone_on_create()
    {
        Contact::create([
            'name' => 'Existing',
            'phone_number' => '254711000111',
        ]);

        $this->postJson('/api/v1/contacts', [
            'name' => 'Duplicate',
            'phone_number' => '0711000111',
        ])->assertStatus(422);

        $this->postJson('/api/v1/contacts', [
            'name' => 'Bad Phone',
            'phone_number' => '123',
        ])->assertStatus(422);
    }

    public function test_can_search_update_and_delete_contact()
    {
        $contact = Contact::create([
            'name' => 'Peter Omondi',
            'phone_number' => '254700112233',
        ]);

        $this->getJson('/api/v1/contacts?search=Peter&limit=10')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->putJson('/api/v1/contacts/' . $contact->id, [
            'name' => 'Peter Omondi Jr',
        ])->assertStatus(200)
            ->assertJsonPath('data.name', 'Peter Omondi Jr');

        $this->deleteJson('/api/v1/contacts/' . $contact->id)
            ->assertStatus(200);

        $this->assertSoftDeleted('contacts', ['id' => $contact->id]);
    }

    public function test_unauthenticated_requests_are_rejected()
    {
        $this->app['auth']->forgetGuards();

        $contact = Contact::create([
            'name' => 'Test User',
            'phone_number' => '254712345678',
        ]);

        $this->getJson('/api/v1/contacts')->assertStatus(401);
        $this->postJson('/api/v1/contacts', [])->assertStatus(401);
        $this->putJson('/api/v1/contacts/' . $contact->id, [])->assertStatus(401);
        $this->deleteJson('/api/v1/contacts/' . $contact->id)->assertStatus(401);
    }

    public function test_can_list_paginated_contacts_and_search_by_phone_number()
    {
        Contact::create(['name' => 'Alice', 'phone_number' => '254711111111']);
        Contact::create(['name' => 'Bob', 'phone_number' => '254722222222']);

        $this->getJson('/api/v1/contacts')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['current_page', 'data', 'total']);

        $this->getJson('/api/v1/contacts?search=222222')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bob');
    }

    public function test_normalizes_alternative_kenyan_phone_formats_and_validates_required_fields()
    {
        $this->postJson('/api/v1/contacts', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'phone_number']);

        $this->postJson('/api/v1/contacts', [
            'name' => 'Safaricom 011',
            'phone_number' => '0112345678',
        ])->assertStatus(201)
            ->assertJsonPath('data.phone_number', '254112345678');

        $this->postJson('/api/v1/contacts', [
            'name' => 'Plus Prefix',
            'phone_number' => '+254733445566',
        ])->assertStatus(201)
            ->assertJsonPath('data.phone_number', '254733445566');
    }

    public function test_update_normalizes_phone_allows_self_phone_and_rejects_duplicate_or_invalid()
    {
        $contactA = Contact::create(['name' => 'Contact A', 'phone_number' => '254700000001']);
        $contactB = Contact::create(['name' => 'Contact B', 'phone_number' => '254700000002']);

        // Updating with own phone number succeeds
        $this->putJson('/api/v1/contacts/' . $contactA->id, [
            'name' => 'Contact A Updated',
            'phone_number' => '0700000001',
        ])->assertStatus(200)
            ->assertJsonPath('data.phone_number', '254700000001');

        // Updating to a new valid local phone normalizes it
        $this->putJson('/api/v1/contacts/' . $contactA->id, [
            'phone_number' => '0799111222',
        ])->assertStatus(200)
            ->assertJsonPath('data.phone_number', '254799111222');

        // Updating to another contact's phone is rejected
        $this->putJson('/api/v1/contacts/' . $contactA->id, [
            'phone_number' => '0700000002',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['phone_number']);

        // Updating with invalid phone is rejected
        $this->putJson('/api/v1/contacts/' . $contactB->id, [
            'phone_number' => 'invalid',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['phone_number']);
    }

    public function test_update_and_delete_return_404_for_missing_contact()
    {
        $missingId = '00000000-0000-0000-0000-000000000000';

        $this->putJson('/api/v1/contacts/' . $missingId, ['name' => 'Ghost'])
            ->assertStatus(404);

        $this->deleteJson('/api/v1/contacts/' . $missingId)
            ->assertStatus(404);
    }

    public function test_paginated_contacts_include_branch_scoped_payment_stats_and_support_local_phone_search()
    {
        $otherBranch = Branch::create(['name' => 'Westlands', 'location' => 'Nairobi']);

        $contact = Contact::create([
            'name' => 'Alice Maina',
            'phone_number' => '254712345678',
        ]);

        // 2 successful payments in teller's branch (1000 + 500 = 1500)
        Transaction::create([
            'branch_id' => $this->teller->branch_id,
            'user_id' => $this->teller->id,
            'contact_id' => $contact->id,
            'amount' => 1000.00,
            'payment_method' => 'mpesa',
            'status' => 'success',
            'mpesa_checkout_request_id' => 'ws_CO_STATS_1',
        ]);
        Transaction::create([
            'branch_id' => $this->teller->branch_id,
            'user_id' => $this->teller->id,
            'contact_id' => $contact->id,
            'amount' => 500.00,
            'payment_method' => 'mpesa',
            'status' => 'success',
            'mpesa_checkout_request_id' => 'ws_CO_STATS_2',
        ]);

        // 1 failed payment in teller's branch (must not be counted)
        Transaction::create([
            'branch_id' => $this->teller->branch_id,
            'user_id' => $this->teller->id,
            'contact_id' => $contact->id,
            'amount' => 999.00,
            'payment_method' => 'mpesa',
            'status' => 'failed',
            'mpesa_checkout_request_id' => 'ws_CO_STATS_3',
        ]);

        // 1 successful payment in another branch (excluded by BranchScope for teller)
        Transaction::create([
            'branch_id' => $otherBranch->id,
            'contact_id' => $contact->id,
            'amount' => 2500.00,
            'payment_method' => 'mpesa',
            'status' => 'success',
            'mpesa_checkout_request_id' => 'ws_CO_STATS_4',
        ]);

        $response = $this->getJson('/api/v1/contacts');
        $response->assertStatus(200)->assertJsonCount(1, 'data');

        $row = $response->json('data.0');
        $this->assertEquals(2, (int) $row['payments_count']);
        $this->assertEquals(1500.0, (float) $row['total_spent']);

        // Local prefix & spaced format search
        $this->getJson('/api/v1/contacts?search=0712')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $contact->id);

        $this->getJson('/api/v1/contacts?search=' . urlencode('0712 345 678'))
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $contact->id);
    }
}
