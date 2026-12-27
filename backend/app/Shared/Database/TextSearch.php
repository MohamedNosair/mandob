<?php

declare(strict_types=1);

namespace App\Shared\Database;

use Closure;
use Illuminate\Database\Eloquent\Builder;

/** "Contains" search that ignores letter case on both MySQL and PostgreSQL, where a plain LIKE does not. */
final class TextSearch
{
    /**
     * @param  list<string>  $columns
     * @return Closure(Builder<*>): void
     */
    public static function anyOf(array $columns, string $text): Closure
    {
        $like = '%'.addcslashes($text, '%_\\').'%';

        return function (Builder $query) use ($columns, $like): void {
            foreach ($columns as $column) {
                $query->orWhereLike($column, $like);
            }
        };
    }
}
