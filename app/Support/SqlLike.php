<?php

namespace App\Support;

final class SqlLike
{
    /**
     * Format term pencarian agar wildcard SQL LIKE (\, %, _) diperlakukan sebagai karakter literal.
     */
    public static function contains(string $term): string
    {
        return '%'.addcslashes($term, '\\%_').'%';
    }
}
