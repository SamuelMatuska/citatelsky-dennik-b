<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Číselníky (žánre, stavy) sú súčasť dát aplikácie – každý test s databázou ich potrebuje.
    protected bool $seed = true;
}
