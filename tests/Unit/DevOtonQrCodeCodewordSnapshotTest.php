<?php

declare(strict_types=1);

namespace DevOton\QrCode\Tests\Unit;

use DevOton\QrCode\Native\ByteModeEncoder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DevOtonQrCodeCodewordSnapshotTest extends TestCase
{
    #[DataProvider('snapshotCases')]
    public function test_byte_mode_encoder_matches_interleaved_codeword_snapshots(
        string $payload,
        string $level,
        int $expectedVersion,
        array $expectedCodewords,
    ): void {
        $encoded = (new ByteModeEncoder)->encode($payload, 'ISO-8859-1', $level);

        $this->assertSame($expectedVersion, $encoded->version());
        $this->assertSame($level, $encoded->errorCorrectionLevel());
        $this->assertSame($expectedCodewords, $encoded->codewords());
    }

    /**
     * @return array<string, array{payload: string, level: string, expectedVersion: int, expectedCodewords: list<int>}>
     */
    public static function snapshotCases(): array
    {
        return [
            'version 1 low hello' => [
                'payload' => 'HELLO',
                'level' => 'low',
                'expectedVersion' => 1,
                'expectedCodewords' => [64, 84, 132, 84, 196, 196, 240, 236, 17, 236, 17, 236, 17, 236, 17, 236, 17, 236, 17, 77, 42, 211, 187, 159, 32, 132],
            ],
            'version 2 low url' => [
                'payload' => 'https://example.com/a',
                'level' => 'low',
                'expectedVersion' => 2,
                'expectedCodewords' => [65, 86, 135, 71, 71, 7, 51, 162, 242, 246, 87, 134, 22, 215, 6, 198, 82, 230, 54, 246, 210, 246, 16, 236, 17, 236, 17, 236, 17, 236, 17, 236, 17, 236, 231, 118, 182, 164, 55, 116, 12, 204, 157, 30],
            ],
            'version 3 quartile multiblock' => [
                'payload' => 'qr-native::payload::001',
                'level' => 'quartile',
                'expectedVersion' => 3,
                'expectedCodewords' => [65, 246, 119, 22, 23, 67, 34, 163, 214, 163, 230, 3, 23, 3, 70, 16, 151, 236, 102, 17, 83, 236, 163, 17, 167, 236, 6, 17, 23, 236, 150, 17, 198, 236, 96, 202, 231, 251, 102, 238, 235, 138, 70, 225, 238, 169, 204, 74, 125, 8, 231, 247, 48, 155, 143, 14, 202, 106, 147, 100, 102, 236, 221, 205, 249, 221, 105, 66, 188, 210],
            ],
            'version 3 medium url' => [
                'payload' => 'https://example.com/native-engine',
                'level' => 'medium',
                'expectedVersion' => 3,
                'expectedCodewords' => [66, 22, 135, 71, 71, 7, 51, 162, 242, 246, 87, 134, 22, 215, 6, 198, 82, 230, 54, 246, 210, 246, 230, 23, 70, 151, 102, 82, 214, 86, 230, 118, 150, 230, 80, 236, 17, 236, 17, 236, 17, 236, 17, 236, 37, 103, 25, 242, 156, 83, 27, 111, 214, 55, 158, 92, 148, 155, 194, 126, 253, 52, 50, 96, 23, 236, 145, 236, 244, 98],
            ],
        ];
    }
}
