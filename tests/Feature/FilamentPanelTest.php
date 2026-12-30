<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FilamentPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_can_open_read_only_panel_sections(): void
    {
        Role::findOrCreate('viewer', 'web');
        $agency = Agency::query()->create(['code' => 'ORG-1', 'name' => 'Área Alfa']);
        $viewer = User::factory()->create(['agency_id' => $agency->id]);
        $viewer->assignRole('viewer');

        foreach (['/admin', '/admin/contracts', '/admin/measurements', '/admin/documents', '/admin/audit-events', '/admin/suppliers'] as $path) {
            $this->actingAs($viewer)->get($path)->assertOk();
        }

        $this->actingAs($viewer)->get('/admin/agencies')->assertForbidden();
        $this->actingAs($viewer)->get('/admin/users')->assertForbidden();
    }

    public function test_panel_redirects_guest_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }
}
