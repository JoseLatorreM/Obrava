<?php

namespace Tests\Unit;

use App\Support\Rut;
use PHPUnit\Framework\TestCase;

class RutTest extends TestCase
{
    public function test_validates_and_formats_chilean_rut(): void
    {
        $this->assertTrue(Rut::isValid('76.123.456-0'));
        $this->assertTrue(Rut::isValid('11111111-1'));
        $this->assertFalse(Rut::isValid('76.123.456-K'));
        $this->assertFalse(Rut::isValid('123'));

        $this->assertSame('76.123.456-0', Rut::format('761234560'));
    }
}
