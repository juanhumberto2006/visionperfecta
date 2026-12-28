<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_tienda_abre_sin_productos(): void
    {
        $this->withoutVite()->get('/')->assertOk();
    }
}
