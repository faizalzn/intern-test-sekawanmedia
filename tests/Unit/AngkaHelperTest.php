<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class AngkaHelperTest extends TestCase
{
    public function test_formats_numbers_indonesian_style(): void
    {
        $this->assertSame('1.081', angka(1081));
        $this->assertSame('120,1', angka(120.1, 1));
        $this->assertSame('15,78', angka('15.78', 2));
        $this->assertSame('9', angka('9.00', 2));
        $this->assertSame('1.250.000', angka(1250000));
        $this->assertSame('0', angka(0, 1));
        $this->assertSame('-', angka(null));
    }
}
