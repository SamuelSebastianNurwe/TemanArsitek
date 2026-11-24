<?php

namespace Tests\Unit\Enums;

use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_registrable_roles_exclude_admin(): void
    {
        $this->assertSame([UserRole::Client, UserRole::Architect], UserRole::registrable());
    }

    public function test_home_routes_per_role(): void
    {
        $this->assertSame('home', UserRole::Client->homeRoute());
        $this->assertSame('architect.dashboard', UserRole::Architect->homeRoute());
        $this->assertSame('admin.dashboard', UserRole::Admin->homeRoute());
    }
}
