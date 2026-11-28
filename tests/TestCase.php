<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Ningún test sale a internet (Nominatim, Open Library, GitHub…): o se simula con Http::fake(), o falla
        Http::preventStrayRequests();
    }
}
