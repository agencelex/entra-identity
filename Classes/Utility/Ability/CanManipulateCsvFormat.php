<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Utility\Ability;

trait CanManipulateCsvFormat
{
    /**
     * @return int[]
     */
    protected function parseIntCsv(string $csv): array
    {
        $csv = trim($csv);
        if ($csv === '') {
            return [];
        }
        $parts = preg_split('/\s*,\s*/', $csv) ?: [];
        $ints = [];
        foreach ($parts as $p) {
            $i = (int)$p;
            if ($i > 0) {
                $ints[] = $i;
            }
        }
        return array_values(array_unique($ints));
    }

    /**
     * @param int[] $ints
     */
    protected function intToCsv(array $ints): string
    {
        $ints = array_values(array_filter($ints, static fn(int $i): bool => $i > 0));
        return $ints === [] ? '' : implode(',', $ints);
    }

    protected function parseStringCsv(string $csv): array
    {
        $csv = trim($csv);
        if ($csv === '') {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn(string $item): string => trim($item),
            explode(',', $csv)
        ))));
    }
}