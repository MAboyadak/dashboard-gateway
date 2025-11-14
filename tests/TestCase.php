<?php

namespace Tests;

use App\Http\Middleware\ApiDataLogger;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    //
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ApiDataLogger::class);
    }
}
