<?php

namespace Tests\Feature\Shared;

use App\Modules\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_login_and_register(): void
    {
        $html = view('shared::layouts.public')->render();

        $this->assertStringContainsString('style/public.css', $html);
        $this->assertStringContainsString(route('login'), $html);
        $this->assertStringContainsString(route('register'), $html);
        $this->assertStringContainsString(route('search.index'), $html);
        $this->assertStringContainsString('Cari Desain', $html);
        $this->assertStringNotContainsString('Keluar', $html);
    }

    public function test_architect_sees_dashboard_and_logout(): void
    {
        $this->actingAs(User::factory()->architect()->create());

        $html = view('shared::layouts.public')->render();

        $this->assertStringContainsString('Dasbor', $html);
        $this->assertStringContainsString('Keluar', $html);
    }

    public function test_client_has_no_dashboard_link(): void
    {
        $this->actingAs(User::factory()->client()->create());

        $html = view('shared::layouts.public')->render();

        $this->assertStringNotContainsString('Dasbor', $html);
        $this->assertStringContainsString('Keluar', $html);
    }
}
