<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

final class ReedSolomonEncoder
{
    public function __construct(
        private readonly GaloisField256 $field = new GaloisField256,
    ) {}

    /**
     * @param  list<int>  $data
     * @return list<int>
     */
    public function encode(array $data, int $ecCodewords): array
    {
        $generator = $this->generatorPolynomial($ecCodewords);
        $remainder = array_fill(0, $ecCodewords, 0);

        foreach ($data as $byte) {
            $factor = ($byte ^ $remainder[0]) & 0xFF;

            array_shift($remainder);
            $remainder[] = 0;

            foreach ($generator as $index => $coefficient) {
                $remainder[$index] ^= $this->field->multiply($coefficient, $factor);
            }
        }

        return array_map(static fn (int $value): int => $value & 0xFF, $remainder);
    }

    /**
     * @return list<int>
     */
    private function generatorPolynomial(int $degree): array
    {
        $polynomial = [1];

        for ($index = 0; $index < $degree; $index++) {
            $polynomial = $this->multiplyPolynomials($polynomial, [1, $this->field->exp($index)]);
        }

        array_shift($polynomial);

        return $polynomial;
    }

    /**
     * @param  list<int>  $left
     * @param  list<int>  $right
     * @return list<int>
     */
    private function multiplyPolynomials(array $left, array $right): array
    {
        $result = array_fill(0, count($left) + count($right) - 1, 0);

        foreach ($left as $leftIndex => $leftValue) {
            foreach ($right as $rightIndex => $rightValue) {
                $result[$leftIndex + $rightIndex] ^= $this->field->multiply($leftValue, $rightValue);
            }
        }

        return $result;
    }
}
