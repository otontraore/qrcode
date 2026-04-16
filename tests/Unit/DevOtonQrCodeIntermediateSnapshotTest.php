<?php

declare(strict_types=1);

namespace DevOton\QrCode\Tests\Unit;

use DevOton\QrCode\Native\BitBuffer;
use DevOton\QrCode\Native\ByteModeEncoder;
use DevOton\QrCode\Native\ErrorCorrectionLevel;
use DevOton\QrCode\Native\ReedSolomonEncoder;
use DevOton\QrCode\Native\VersionData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class DevOtonQrCodeIntermediateSnapshotTest extends TestCase
{
    #[DataProvider('intermediateCases')]
    public function test_byte_mode_encoder_matches_data_codeword_snapshot(
        string $payload,
        string $level,
        int $expectedVersion,
        array $expectedDataCodewords,
        array $expectedDataBlocks,
        array $expectedErrorCorrectionBlocks,
    ): void {
        $snapshot = $this->buildIntermediateSnapshot($payload, $level);

        $this->assertSame($expectedVersion, $snapshot['version']);
        $this->assertSame($expectedDataCodewords, $snapshot['data_codewords']);
        $this->assertSame($expectedDataBlocks, $snapshot['data_blocks']);
        $this->assertSame($expectedErrorCorrectionBlocks, $snapshot['ec_blocks']);
    }

    /**
     * @return array<string, array{payload: string, level: string, expectedVersion: int, expectedDataCodewords: list<int>, expectedDataBlocks: list<list<int>>, expectedErrorCorrectionBlocks: list<list<int>>}>
     */
    public static function intermediateCases(): array
    {
        return [
            'version 1 low hello' => [
                'payload' => 'HELLO',
                'level' => 'low',
                'expectedVersion' => 1,
                'expectedDataCodewords' => [64, 84, 132, 84, 196, 196, 240, 236, 17, 236, 17, 236, 17, 236, 17, 236, 17, 236, 17],
                'expectedDataBlocks' => [
                    [64, 84, 132, 84, 196, 196, 240, 236, 17, 236, 17, 236, 17, 236, 17, 236, 17, 236, 17],
                ],
                'expectedErrorCorrectionBlocks' => [
                    [77, 42, 211, 187, 159, 32, 132],
                ],
            ],
            'version 3 quartile multiblock' => [
                'payload' => 'qr-native::payload::001',
                'level' => 'quartile',
                'expectedVersion' => 3,
                'expectedDataCodewords' => [65, 119, 23, 34, 214, 230, 23, 70, 151, 102, 83, 163, 167, 6, 23, 150, 198, 246, 22, 67, 163, 163, 3, 3, 16, 236, 17, 236, 17, 236, 17, 236, 17, 236],
                'expectedDataBlocks' => [
                    [65, 119, 23, 34, 214, 230, 23, 70, 151, 102, 83, 163, 167, 6, 23, 150, 198],
                    [246, 22, 67, 163, 163, 3, 3, 16, 236, 17, 236, 17, 236, 17, 236, 17, 236],
                ],
                'expectedErrorCorrectionBlocks' => [
                    [96, 231, 102, 235, 70, 238, 204, 125, 231, 48, 143, 202, 147, 102, 221, 249, 105, 188],
                    [202, 251, 238, 138, 225, 169, 74, 8, 247, 155, 14, 106, 100, 236, 205, 221, 66, 210],
                ],
            ],
            'version 3 medium url' => [
                'payload' => 'https://example.com/native-engine',
                'level' => 'medium',
                'expectedVersion' => 3,
                'expectedDataCodewords' => [66, 22, 135, 71, 71, 7, 51, 162, 242, 246, 87, 134, 22, 215, 6, 198, 82, 230, 54, 246, 210, 246, 230, 23, 70, 151, 102, 82, 214, 86, 230, 118, 150, 230, 80, 236, 17, 236, 17, 236, 17, 236, 17, 236],
                'expectedDataBlocks' => [
                    [66, 22, 135, 71, 71, 7, 51, 162, 242, 246, 87, 134, 22, 215, 6, 198, 82, 230, 54, 246, 210, 246, 230, 23, 70, 151, 102, 82, 214, 86, 230, 118, 150, 230, 80, 236, 17, 236, 17, 236, 17, 236, 17, 236],
                ],
                'expectedErrorCorrectionBlocks' => [
                    [37, 103, 25, 242, 156, 83, 27, 111, 214, 55, 158, 92, 148, 155, 194, 126, 253, 52, 50, 96, 23, 236, 145, 236, 244, 98],
                ],
            ],
        ];
    }

    /**
     * @return array{version: int, data_codewords: list<int>, data_blocks: list<list<int>>, ec_blocks: list<list<int>>}
     */
    private function buildIntermediateSnapshot(string $payload, string $level): array
    {
        $encoder = new ByteModeEncoder(new ReedSolomonEncoder);
        $reflection = new ReflectionClass(ByteModeEncoder::class);
        $encodeContent = $reflection->getMethod('encodeContent');
        $chooseVersion = $reflection->getMethod('chooseVersion');
        $terminateBits = $reflection->getMethod('terminateBits');

        $normalizedLevel = ErrorCorrectionLevel::normalize($level);
        $contentBytes = $encodeContent->invoke($encoder, $payload, 'ISO-8859-1');
        $version = $chooseVersion->invoke($encoder, count($contentBytes), $normalizedLevel);

        $buffer = new BitBuffer;
        $buffer->appendBits(0b0100, 4);
        $buffer->appendBits(count($contentBytes), VersionData::characterCountBits($version));

        foreach ($contentBytes as $byte) {
            $buffer->appendByte($byte);
        }

        $terminateBits->invoke($encoder, $buffer, VersionData::dataCodewords($version, $normalizedLevel));

        $dataCodewords = $buffer->toBytes();
        $config = VersionData::errorCorrectionConfig($version, $normalizedLevel);
        $dataBlocks = [];
        $errorCorrectionBlocks = [];
        $offset = 0;
        $reedSolomonEncoder = new ReedSolomonEncoder;

        foreach ($config['blocks'] as $block) {
            for ($index = 0; $index < $block['count']; $index++) {
                $dataBlock = array_slice($dataCodewords, $offset, $block['data_codewords']);
                $offset += $block['data_codewords'];

                $dataBlocks[] = $dataBlock;
                $errorCorrectionBlocks[] = $reedSolomonEncoder->encode($dataBlock, $config['ec_codewords_per_block']);
            }
        }

        return [
            'version' => $version,
            'data_codewords' => $dataCodewords,
            'data_blocks' => $dataBlocks,
            'ec_blocks' => $errorCorrectionBlocks,
        ];
    }
}
