<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

use InvalidArgumentException;

final class ByteModeEncoder
{
    public function __construct(
        private readonly ReedSolomonEncoder $reedSolomonEncoder = new ReedSolomonEncoder,
    ) {}

    public function encode(string $content, string $encoding, string $errorCorrectionLevel): EncodedQrData
    {
        $level = ErrorCorrectionLevel::normalize($errorCorrectionLevel);
        $bytes = $this->encodeContent($content, $encoding);
        $version = $this->chooseVersion(count($bytes), $level);

        $bitBuffer = new BitBuffer;
        $bitBuffer->appendBits(0b0100, 4);
        $bitBuffer->appendBits(count($bytes), VersionData::characterCountBits($version));

        foreach ($bytes as $byte) {
            $bitBuffer->appendByte($byte);
        }

        $dataCodewords = VersionData::dataCodewords($version, $level);
        $this->terminateBits($bitBuffer, $dataCodewords);

        return new EncodedQrData(
            $version,
            $level,
            $this->interleaveWithErrorCorrection($bitBuffer->toBytes(), $version, $level),
        );
    }

    /** @return list<int> */
    private function encodeContent(string $content, string $encoding): array
    {
        $bytes = strcasecmp($encoding, 'UTF-8') === 0 ? $content : @iconv('UTF-8', $encoding, $content);

        if ($bytes === false) {
            throw new InvalidArgumentException("Could not encode content to [{$encoding}].");
        }

        $encoded = [];
        $length = strlen($bytes);

        for ($index = 0; $index < $length; $index++) {
            $encoded[] = ord($bytes[$index]);
        }

        return $encoded;
    }

    private function chooseVersion(int $payloadLength, string $level): int
    {
        for ($version = 1; $version <= 40; $version++) {
            $bitsNeeded = 4 + VersionData::characterCountBits($version) + ($payloadLength * 8);

            if ($bitsNeeded <= VersionData::dataCodewords($version, $level) * 8) {
                return $version;
            }
        }

        throw new InvalidArgumentException('QR payload is too large for byte mode.');
    }

    private function terminateBits(BitBuffer $buffer, int $numDataBytes): void
    {
        $capacity = $numDataBytes * 8;

        if ($buffer->count() > $capacity) {
            throw new InvalidArgumentException('Data bits cannot fit in the QR code.');
        }

        $terminatorBits = min(4, $capacity - $buffer->count());
        for ($index = 0; $index < $terminatorBits; $index++) {
            $buffer->appendBit(0);
        }

        while ($buffer->count() % 8 !== 0) {
            $buffer->appendBit(0);
        }

        $padding = [0xEC, 0x11];
        $paddingIndex = 0;

        while (count($buffer->toBytes()) < $numDataBytes) {
            $buffer->appendByte($padding[$paddingIndex % 2]);
            $paddingIndex++;
        }
    }

    /**
     * @param  list<int>  $dataBytes
     * @return list<int>
     */
    private function interleaveWithErrorCorrection(array $dataBytes, int $version, string $level): array
    {
        $config = VersionData::errorCorrectionConfig($version, $level);
        $dataBlocks = [];
        $errorBlocks = [];
        $offset = 0;
        $maxDataBlockLength = 0;

        foreach ($config['blocks'] as $block) {
            for ($count = 0; $count < $block['count']; $count++) {
                $blockData = array_slice($dataBytes, $offset, $block['data_codewords']);
                $offset += $block['data_codewords'];

                $dataBlocks[] = $blockData;
                $errorBlocks[] = $this->reedSolomonEncoder->encode($blockData, $config['ec_codewords_per_block']);
                $maxDataBlockLength = max($maxDataBlockLength, count($blockData));
            }
        }

        if ($offset !== count($dataBytes)) {
            throw new InvalidArgumentException('Data bytes do not match block layout.');
        }

        $interleaved = [];
        $numBlocks = count($dataBlocks);

        for ($index = 0; $index < $maxDataBlockLength; $index++) {
            for ($blockIndex = 0; $blockIndex < $numBlocks; $blockIndex++) {
                if (isset($dataBlocks[$blockIndex][$index])) {
                    $interleaved[] = $dataBlocks[$blockIndex][$index];
                }
            }
        }

        for ($index = 0; $index < $config['ec_codewords_per_block']; $index++) {
            for ($blockIndex = 0; $blockIndex < $numBlocks; $blockIndex++) {
                $interleaved[] = $errorBlocks[$blockIndex][$index];
            }
        }

        if (count($interleaved) !== VersionData::totalCodewords($version, $level)) {
            throw new InvalidArgumentException('Interleaved QR codeword count mismatch.');
        }

        return $interleaved;
    }
}
