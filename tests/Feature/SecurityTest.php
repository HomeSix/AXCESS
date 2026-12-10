<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_route_is_throttled(): void
    {
        $middleware = Route::getRoutes()->getByName('login')?->gatherMiddleware()
            ?? Route::getRoutes()->getByAction('App\Http\Controllers\Auth\LoginController@login')?->gatherMiddleware();

        $route = collect(Route::getRoutes())->first(
            fn ($route) => $route->uri() === 'login' && in_array('POST', $route->methods(), true)
        );

        $this->assertNotNull($route);
        $this->assertContains('throttle:5,1', $route->gatherMiddleware());
    }

    public function test_repeated_failed_logins_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'nobody@axcess.test',
                'password' => 'wrong',
            ])->assertRedirect('/login');
        }

        $this->from('/login')->post('/login', [
            'email' => 'nobody@axcess.test',
            'password' => 'wrong',
        ])->assertStatus(429);
    }

    public function test_guests_cannot_reach_any_protected_page(): void
    {
        foreach (['/', '/schedule', '/leave', '/reports', '/staff', '/standby', '/settings', '/audit'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }

    public function test_guests_cannot_perform_mutations(): void
    {
        $this->post('/leave', [])->assertRedirect('/login');
        $this->post('/schedule', [])->assertRedirect('/login');
        $this->post('/staff', [])->assertRedirect('/login');
        $this->post('/standby', [])->assertRedirect('/login');
        $this->delete('/staff/1')->assertRedirect('/login');
    }

    public function test_staff_cannot_reach_management_pages(): void
    {
        $branch = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);

        $staff = User::query()->create([
            'name' => 'Staff', 'email' => 'staff@axcess.test', 'password' => 'password',
            'role' => 'staff', 'branch_id' => $branch->id, 'status' => 'active',
        ]);

        foreach (['/staff', '/staff/create', '/standby', '/standby/create', '/settings', '/audit', '/schedule/create'] as $uri) {
            $this->actingAs($staff)->get($uri)->assertForbidden();
        }
    }

    public function test_unknown_fields_cannot_be_mass_assigned(): void
    {
        $branch = Branch::query()->create([
            'name' => 'Main Clinic', 'code' => 'MAIN', 'opens_at' => '08:00', 'closes_at' => '22:00',
        ]);

        $admin = User::query()->create([
            'name' => 'Admin', 'email' => 'admin@axcess.test', 'password' => 'password',
            'role' => 'admin', 'status' => 'active',
        ]);

        $this->actingAs($admin)->post('/branches', [
            'name' => 'North Clinic',
            'code' => 'NORTH',
            'opens_at' => '08:00',
            'closes_at' => '18:00',
            'id' => 9999,
            'created_at' => '2000-01-01 00:00:00',
        ])->assertRedirect();

        $branch = Branch::query()->where('code', 'NORTH')->firstOrFail();

        $this->assertNotSame(9999, $branch->id);
        $this->assertNotSame('2000-01-01 00:00:00', $branch->created_at->toDateTimeString());
    }
}
