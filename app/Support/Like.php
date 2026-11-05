<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;

/**
 * Safe "contains" search. Uses '!' as the escape character because SQLite has no
 * default LIKE escape (unlike MySQL) and an explicit ESCAPE clause works on both.
 */
class Like
{
    /** A %...% pattern with the user's wildcards neutralised. */
    public static function contains(string $search): string
    {
        return '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    /**
     * Restrict the query to rows where any of the columns contains the term.
     * A null or blank term leaves the query untouched.
     *
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @param  list<string>  $columns
     * @return TBuilder
     */
    public static function search(Builder $query, ?string $term, array $columns): Builder
    {
        if ($term === null || $term === '') {
            return $query;
        }

        $pattern = self::contains($term);

        $query->where(function (Builder $w) use ($columns, $pattern) {
            foreach ($columns as $column) {
                self::orWhere($w, $column, $pattern);
            }
        });

        return $query;
    }

    /**
     * Add `OR column LIKE pattern ESCAPE '!'` to the query.
     *
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    public static function orWhere(Builder $query, string $column, string $pattern): Builder
    {
        // @phpstan-ignore argument.type (the SQL is a grammar-wrapped column name from code, never user input; the term is bound)
        $query->orWhereRaw($query->getGrammar()->wrap($column)." like ? escape '!'", [$pattern]);

        return $query;
    }
}
