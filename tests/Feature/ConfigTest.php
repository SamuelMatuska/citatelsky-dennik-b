<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfigTest extends TestCase
{
    public function test_application_timezone_is_europe_bratislava(): void
    {
        $this->assertSame('Europe/Bratislava', config('app.timezone'));
        $this->assertSame('Europe/Bratislava', date_default_timezone_get());
        $this->assertSame('Europe/Bratislava', now()->timezoneName);
    }
}
