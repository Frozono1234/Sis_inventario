<?php

declare(strict_types=1);

namespace SisInventario\Helpers;

final class ViewHelper
{
    private function __construct()
    {
    }

    public static function escape(mixed $value): string
    {
        return htmlspecialchars(
            (string) ($value ?? ''),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}
