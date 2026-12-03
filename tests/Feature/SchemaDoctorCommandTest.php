<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaDoctorCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_schema_doctor_passes_when_schema_is_current(): void
    {
        $this->artisan('j-zakat:doctor')->assertExitCode(0);
    }
}
