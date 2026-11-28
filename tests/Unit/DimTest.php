<?php

namespace Tests\Unit;

use App\Support\Dim;
use PHPUnit\Framework\TestCase;

class DimTest extends TestCase
{
    public function test_feet_and_inches(): void
    {
        $this->assertSame("8'8\" (104\")", Dim::ft(104));
        $this->assertSame("7' (84\")", Dim::ft(84));
        $this->assertSame('16"', Dim::ft(16));
        $this->assertSame("6'8\" x 4'9\" (80\" x 57\")", Dim::size(80, 57, null));
        $this->assertSame('16" x 12"', Dim::size(16, 12));
    }

    public function test_rewrites_free_text(): void
    {
        $this->assertSame("Main run 8'4\"-9' (100-108\"), 16 in deep, already 8'8\" (104\")",
            Dim::rewrite("Main run 100-108 in, 16 in deep, already 8'8\" (104\")"));
    }
}
