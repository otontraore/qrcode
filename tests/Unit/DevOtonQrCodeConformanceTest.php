<?php

declare(strict_types=1);

namespace DevOton\QrCode\Tests\Unit;

use DevOton\QrCode\Native\NativeQrCode;
use DevOton\QrCode\Native\NativeQrCodeEngine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DevOtonQrCodeConformanceTest extends TestCase
{
    #[DataProvider('conformanceCases')]
    public function test_native_engine_matches_known_version_and_mask(
        string $payload,
        string $level,
        int $expectedVersion,
        int $expectedMask,
        int $expectedSize,
        int $expectedDarkModules,
        string $expectedFirstRow,
        string $expectedMiddleRow,
        string $expectedLastRow,
    ): void {
        $native = $this->encodeNative($payload, $level);

        $this->assertSame($expectedVersion, $native->version());
        $this->assertSame($expectedMask, $native->maskPattern());
        $this->assertSame($expectedSize, $native->size());
    }

    #[DataProvider('conformanceCases')]
    public function test_native_engine_matches_known_matrix_snapshot(
        string $payload,
        string $level,
        int $expectedVersion,
        int $expectedMask,
        int $expectedSize,
        int $expectedDarkModules,
        string $expectedFirstRow,
        string $expectedMiddleRow,
        string $expectedLastRow,
    ): void {
        $native = $this->encodeNative($payload, $level);
        $rows = array_map(
            static fn (array $row): string => implode('', array_map(static fn (bool $cell): string => $cell ? '1' : '0', $row)),
            $native->matrix()->rows(),
        );

        $this->assertSame($expectedVersion, $native->version());
        $this->assertSame($expectedMask, $native->maskPattern());
        $this->assertSame($expectedSize, $native->size());
        $this->assertSame($expectedDarkModules, array_sum(array_map(static fn (string $row): int => substr_count($row, '1'), $rows)));
        $this->assertSame($expectedFirstRow, $rows[0]);
        $this->assertSame($expectedMiddleRow, $rows[intdiv(count($rows), 2)]);
        $this->assertSame($expectedLastRow, $rows[array_key_last($rows)]);
    }

    /**
     * @return array<string, array{payload: string, level: string, expectedVersion: int, expectedMask: int, expectedSize: int, expectedDarkModules: int, expectedFirstRow: string, expectedMiddleRow: string, expectedLastRow: string}>
     */
    public static function conformanceCases(): array
    {
        return [
            'version 2 low' => [
                'payload' => 'https://example.com/a',
                'level' => 'low',
                'expectedVersion' => 2,
                'expectedMask' => 4,
                'expectedSize' => 25,
                'expectedDarkModules' => 328,
                'expectedFirstRow' => '1111111011101011101111111',
                'expectedMiddleRow' => '0000011110101000011101111',
                'expectedLastRow' => '1111111011110111011000111',
            ],
            'version 3 medium' => [
                'payload' => 'https://example.com/native-engine',
                'level' => 'medium',
                'expectedVersion' => 3,
                'expectedMask' => 5,
                'expectedSize' => 29,
                'expectedDarkModules' => 437,
                'expectedFirstRow' => '11111110000001110100001111111',
                'expectedMiddleRow' => '01001111111101111000101111100',
                'expectedLastRow' => '11111110100000110101011110100',
            ],
            'version 3 quartile' => [
                'payload' => 'qr-native::payload::001',
                'level' => 'quartile',
                'expectedVersion' => 3,
                'expectedMask' => 6,
                'expectedSize' => 29,
                'expectedDarkModules' => 436,
                'expectedFirstRow' => '11111110010001001001101111111',
                'expectedMiddleRow' => '10111111011101011011111111101',
                'expectedLastRow' => '11111110000011010001011001000',
            ],
            'version 11 high' => [
                'payload' => str_repeat('https://devoton.test/', 6),
                'level' => 'high',
                'expectedVersion' => 11,
                'expectedMask' => 2,
                'expectedSize' => 61,
                'expectedDarkModules' => 1960,
                'expectedFirstRow' => '1111111011101001011100000010110101101101111001000001101111111',
                'expectedMiddleRow' => '0111101010100000111110000101101010001100010100110100101011011',
                'expectedLastRow' => '1111111000001000101101011010010010110000001100111110010111111',
            ],
        ];
    }

    private function encodeNative(string $payload, string $level): NativeQrCode
    {
        return (new NativeQrCodeEngine)->generate($payload, 'ISO-8859-1', $level);
    }
}
