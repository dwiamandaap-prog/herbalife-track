<?php

namespace Tests\Unit;

use App\Support\NomorWhatsapp;
use PHPUnit\Framework\TestCase;

class NomorWhatsappTest extends TestCase
{
    public function test_normalisasi(): void
    {
        $this->assertSame('6281234567890', NomorWhatsapp::normalisasi('081234567890'));
        $this->assertSame('6281234567890', NomorWhatsapp::normalisasi('+62 812-3456-7890'));
        $this->assertSame('6281234567890', NomorWhatsapp::normalisasi('81234567890'));
        $this->assertSame('', NomorWhatsapp::normalisasi('abc'));
        $this->assertNull(NomorWhatsapp::normalisasi(null));
    }

    public function test_valid(): void
    {
        $this->assertTrue(NomorWhatsapp::valid('6281234567890'));
        $this->assertFalse(NomorWhatsapp::valid('081234567890'));
        $this->assertFalse(NomorWhatsapp::valid('62812'));
        $this->assertFalse(NomorWhatsapp::valid(null));
    }

    public function test_tautan_wa_me_meng_encode_pesan(): void
    {
        $this->assertSame('https://wa.me/6281?text=Halo%20Budi%21', NomorWhatsapp::tautan('6281', 'Halo Budi!'));
    }
}
