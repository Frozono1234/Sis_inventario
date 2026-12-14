<?php

declare(strict_types=1);

namespace SisInventario\Helpers;

final class DashboardPresenter
{
    private function __construct()
    {
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function withBarWidths(array $rows): array
    {
        $maximum = 0;
        foreach ($rows as $row) {
            $maximum = max($maximum, (int) ($row['total'] ?? 0));
        }

        foreach ($rows as &$row) {
            $total = (int) ($row['total'] ?? 0);
            $row['ancho'] = $maximum > 0
                ? (int) round($total / $maximum * 100)
                : 0;
        }
        unset($row);

        return $rows;
    }
}
