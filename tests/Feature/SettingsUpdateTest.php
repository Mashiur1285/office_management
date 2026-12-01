<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * The settings form carries a logo, so it is sent as multipart. PHP only
 * parses a multipart body on POST — a PUT arrives empty and every field reads
 * as missing, which is why the form spoofs its method.
 */
class SettingsUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('settings.update', 'web'));
        $user->givePermissionTo(Permission::findOrCreate('settings.view', 'web'));
        $this->actingAs($user);

        Setting::getSettings();
    }

    public function test_the_company_name_can_be_changed(): void
    {
        $this->post('/settings', [
            '_method' => 'put',
            'app_name' => 'Aurora Digital Labs',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('Aurora Digital Labs', Setting::getSettings()->fresh()->app_name);
    }

    /** The form the browser sends: multipart, with the method spoofed. */
    public function test_a_name_sent_with_the_logo_is_not_lost(): void
    {
        Storage::fake('public');

        $this->post('/settings', [
            '_method' => 'put',
            'app_name' => 'Aurora Digital Labs',
            'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $settings = Setting::getSettings()->fresh();

        $this->assertSame('Aurora Digital Labs', $settings->app_name);
        $this->assertNotNull($settings->logo_path, 'The logo was stored.');
        Storage::disk('public')->assertExists($settings->logo_path);
    }

    /**
     * The row is found by being the only one. Keyed on id 1 instead, a table
     * whose counter had moved on would gain a new row on every save.
     */
    public function test_the_settings_row_is_never_duplicated(): void
    {
        $this->post('/settings', ['_method' => 'put', 'app_name' => 'First'])->assertRedirect();
        $this->post('/settings', ['_method' => 'put', 'app_name' => 'Second'])->assertRedirect();

        $this->assertSame(1, Setting::query()->count());
        $this->assertSame('Second', Setting::getSettings()->fresh()->app_name);
    }

    public function test_an_empty_name_is_still_refused(): void
    {
        $this->post('/settings', [
            '_method' => 'put',
            'app_name' => '',
        ])->assertSessionHasErrors('app_name');
    }
}
