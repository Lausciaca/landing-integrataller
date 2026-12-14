<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Never reach the real SaaS (prices) or third parties from a test.
        Http::preventStrayRequests();

        // The lifetime promo stays live in tests no matter the calendar date (PromoTest covers the deadline).
        config(['landing.promo.hasta' => now()->addDays(10)->format('Y-m-d H:i:s'), 'landing.promo.descuento_pct' => 50]);
    }
}
