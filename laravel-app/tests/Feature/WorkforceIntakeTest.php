<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkforceIntakeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_employer_inquiry_is_validated_and_saved_from_public_form(): void
    {
        $this->postJson('/api/employer-inquiries', [
            'company_name' => 'KensGlobal Test Employer',
            'email' => 'hiring@example.test',
            'phone' => '+254700000000',
            'destination_country' => 'Germany',
            'position' => 'Solar electrician',
            'workers_needed' => 10,
            'target_start_date' => 'June 2027',
            'description' => 'We need qualified electricians for a new solar installation project.',
        ])->assertCreated()->assertJsonPath('message', 'Thank you. KensGlobal has received your workforce request and will contact you.');

        $this->assertDatabaseHas('employer_inquiries', [
            'company_name' => 'KensGlobal Test Employer',
            'email' => 'hiring@example.test',
            'workers_needed' => 10,
            'status' => 'new',
        ]);
    }

    public function test_recruitment_partner_cannot_list_unassigned_applications(): void
    {
        $partner = User::factory()->create(['role' => 'recruitment_partner']);
        $partner->assignRole('recruitment_partner');

        $this->actingAs($partner)->getJson('/api/applications')->assertForbidden();
    }
}
