<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support;

use Normalizer;

/**
 * Text normalisation shared by fingerprints, comparison keys and duplicate
 * scoring: Unicode NFC, trimmed, internal whitespace collapsed and
 * case-folded (Unicode full case folding).
 */
final class Text
{
    public static function fold(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $normalised = Normalizer::normalize($value, Normalizer::FORM_C);
        $collapsed = (string) preg_replace('/\s+/u', ' ', trim(is_string($normalised) ? $normalised : $value));

        return mb_convert_case($collapsed, MB_CASE_FOLD, 'UTF-8');
    }

    /**
     * Folded, with combining marks removed, for comparing names written with
     * and without accents.
     */
    public static function plain(?string $value): string
    {
        $decomposed = Normalizer::normalize(self::fold($value), Normalizer::FORM_D);

        return (string) preg_replace('/\p{Mn}+/u', '', is_string($decomposed) ? $decomposed : self::fold($value));
    }

    /**
     * Jaro-Winkler similarity of two strings, 0 to 1, by code point.
     */
    public static function jaroWinkler(string $first, string $second): float
    {
        $a = mb_str_split($first);
        $b = mb_str_split($second);
        $lengthA = count($a);
        $lengthB = count($b);

        if ($lengthA === 0 && $lengthB === 0) {
            return 1.0;
        }

        if ($lengthA === 0 || $lengthB === 0) {
            return 0.0;
        }

        $window = max(0, intdiv(max($lengthA, $lengthB), 2) - 1);
        $matchedA = array_fill(0, $lengthA, false);
        $matchedB = array_fill(0, $lengthB, false);
        $matches = 0;

        for ($i = 0; $i < $lengthA; $i++) {
            $from = max(0, $i - $window);
            $to = min($i + $window + 1, $lengthB);

            for ($j = $from; $j < $to; $j++) {
                if (! $matchedB[$j] && $a[$i] === $b[$j]) {
                    $matchedA[$i] = true;
                    $matchedB[$j] = true;
                    $matches++;

                    break;
                }
            }
        }

        if ($matches === 0) {
            return 0.0;
        }

        $transpositions = 0;
        $k = 0;

        for ($i = 0; $i < $lengthA; $i++) {
            if (! $matchedA[$i]) {
                continue;
            }

            while (! $matchedB[$k]) {
                $k++;
            }

            if ($a[$i] !== $b[$k]) {
                $transpositions++;
            }

            $k++;
        }

        $jaro = ($matches / $lengthA + $matches / $lengthB + ($matches - $transpositions / 2) / $matches) / 3;
        $prefix = 0;

        for ($i = 0; $i < min(4, $lengthA, $lengthB) && $a[$i] === $b[$i]; $i++) {
            $prefix++;
        }

        return $jaro + $prefix * 0.1 * (1 - $jaro);
    }
}
