<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Online, calling and e-visa status track manpower processing, so they belong
 * to manpower clients only — a plain air-ticket customer has no such stages.
 */
class ClientManpowerStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('client.view', 'web'));
        $this->actingAs($user);
    }

    public function test_a_plain_client_is_not_manpower(): void
    {
        $client = Client::create(['name' => 'Maisha', 'passport_number' => 'MA1234567']);

        $this->assertFalse($client->isManpower(), 'Nothing manpower has been filled in.');
    }

    /**
     * The status columns default to 'pending', so an untouched default must not
     * be mistaken for manpower work — otherwise every client would qualify.
     */
    public function test_untouched_pending_statuses_do_not_make_a_client_manpower(): void
    {
        $client = Client::create([
            'name' => 'Maisha', 'passport_number' => 'MA1234567',
            'fit_status' => 'pending', 'online_status' => 'pending',
            'calling_status' => 'pending', 'evisa_status' => 'pending',
        ]);

        $this->assertFalse($client->isManpower());
    }

    public function test_a_moved_status_marks_the_client_as_manpower(): void
    {
        $client = Client::create([
            'name' => 'Ripon', 'passport_number' => 'RP1234567',
            'online_status' => 'completed',
        ]);

        $this->assertTrue($client->isManpower());
    }

    public function test_placement_or_medical_details_mark_the_client_as_manpower(): void
    {
        $client = Client::create([
            'name' => 'Liza', 'passport_number' => 'LZ1234567',
            'job_sector' => 'Construction',
        ]);

        $this->assertTrue($client->isManpower());
    }

    public function test_the_detail_page_hides_processing_status_for_a_plain_client(): void
    {
        $client = Client::create(['name' => 'Maisha', 'passport_number' => 'MA1234567']);

        $this->get("/clients/{$client->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('client.is_manpower', false));
    }

    public function test_the_detail_page_shows_processing_status_for_a_manpower_client(): void
    {
        $client = Client::create([
            'name' => 'Ripon', 'passport_number' => 'RP1234567',
            'documents_submitted_to' => 'agency',
        ]);

        $this->get("/clients/{$client->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('client.is_manpower', true));
    }
}
