<?php

declare(strict_types=1);

namespace DevOton\QrCode\Tests\Unit;

use DevOton\QrCode\Native\BitBuffer;
use DevOton\QrCode\Native\GaloisField256;
use DevOton\QrCode\Native\ReedSolomonEncoder;
use PHPUnit\Framework\TestCase;

class DevOtonQrCodeNativeFoundationTest extends TestCase
{
    public function test_bit_buffer_appends_bits_and_bytes_consistently(): void
    {
        $buffer = new BitBuffer;
        $buffer->appendBits(0b0100, 4);
        $buffer->appendByte(0x41);

        $this->assertSame(12, $buffer->count());
        $this->assertSame([0x44, 0x10], $buffer->toBytes());
    }

    public function test_galois_field_multiplication_matches_qr_field_examples(): void
    {
        $field = new GaloisField256;

        $this->assertSame(0, $field->multiply(0, 45));
        $this->assertSame(45, $field->multiply(1, 45));
        $this->assertSame($field->multiply(45, 32), $field->multiply(32, 45));
    }

    public function test_reed_solomon_encoder_returns_requested_number_of_codewords(): void
    {
        $encoder = new ReedSolomonEncoder;
        $result = $encoder->encode([32, 91, 11, 120], 10);

        $this->assertCount(10, $result);
        $this->assertSame([34, 157, 12, 151, 125, 198, 183, 78, 163, 205], $result);
        foreach ($result as $value) {
            $this->assertGreaterThanOrEqual(0, $value);
            $this->assertLessThanOrEqual(255, $value);
        }
    }
}
