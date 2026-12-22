<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploymentCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_deploy_check_passes_when_migrations_and_required_tables_are_present(): void
    {
        $this->artisan('qcomos:deploy-check')->assertExitCode(0);
    }
}
