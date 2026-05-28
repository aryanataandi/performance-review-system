<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $permission = Permission::create(['name' => 'manage settings']);
        $adminRole = Role::create(['name' => 'admin']);
        $adminRole->givePermissionTo($permission);

        Role::create(['name' => 'employee']);
    }

    public function test_admin_can_view_settings_page(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->get(route('admin.settings.index'));

        $response->assertOk();
        $response->assertSee('Application Settings');
    }

    public function test_non_admin_cannot_view_settings_page(): void
    {
        $employee = User::factory()->create();
        $employee->assignRole('employee');

        $response = $this->actingAs($employee)->get(route('admin.settings.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_update_app_name_and_theme(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        Volt::actingAs($admin)
            ->test('admin.settings.index')
            ->set('appName', 'New App Name')
            ->set('appTheme', 'dark')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals('New App Name', Setting::getVal('app_name'));
        $this->assertEquals('dark', Setting::getVal('app_theme'));
    }

    public function test_layout_uses_saved_app_theme(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        Setting::setVal('app_theme', 'winter');

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('data-theme="winter"', false);
    }

    public function test_admin_cannot_save_invalid_theme(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        Volt::actingAs($admin)
            ->test('admin.settings.index')
            ->set('appName', 'Performance Review')
            ->set('appTheme', 'not-a-real-theme')
            ->call('save')
            ->assertHasErrors(['appTheme']);
    }

    public function test_admin_can_upload_and_delete_logo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $file = UploadedFile::fake()->image('logo.jpg');

        $component = Volt::actingAs($admin)
            ->test('admin.settings.index')
            ->set('newAppLogo', $file)
            ->call('save')
            ->assertHasNoErrors();

        $logoPath = Setting::getVal('app_logo');
        $this->assertNotNull($logoPath);
        Storage::disk('public')->assertExists($logoPath);

        // Delete logo
        $component->call('deleteLogo');

        $this->assertNull(Setting::getVal('app_logo'));
        Storage::disk('public')->assertMissing($logoPath);
    }
}
