<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait Searchable
{
    /**
     * Matches the term anywhere in one of the columns, with % and _ as ordinary characters.
     *
     * The escape character is named because SQLite has none by default,
     * and it is not a backslash because MySQL and SQLite write that differently.
     *
     * @param  array<int, string>  $columns
     */
    public function scopeSearch(Builder $query, array $columns, string $term): void
    {
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->where(function (Builder $query) use ($columns, $like): void {
            foreach ($columns as $column) {
                $query->orWhereRaw("{$query->getGrammar()->wrap($column)} like ? escape '!'", [$like]);
            }
        });
    }
}
