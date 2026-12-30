<?php

namespace Tests;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Every test starts with the roles seeded, as every database does: an account's role column
     * follows its role (User), and the endpoints let a caller through by that role.
     */
    protected bool $seed = true;

    protected string $seeder = RolePermissionSeeder::class;
}
