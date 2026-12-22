<?php

declare(strict_types=1);

namespace Light\App\Helper;

use Doctrine\ORM\Tools\Pagination\Paginator as DoctrinePaginator;

use function array_key_exists;
use function ceil;
use function filter_var;
use function in_array;
use function intdiv;
use function is_string;
use function max;
use function min;
use function range;
use function strlen;

use const FILTER_VALIDATE_INT;

/**
 * @template T
 */
class Paginator
{
    public const DEFAULT_LIMIT = 10;
    public const MAX_LIMIT     = 100;
    public const MAX_PAGE      = 10_000;

    /**
     * @param array<non-empty-string, mixed> $params
     * @param non-empty-string $sort
     * @param non-empty-string $dir
     * @return array{
     *     offset: int,
     *     limit: int,
     *     page: int,
     *     sort: non-empty-string,
     *     dir: non-empty-string
     * }
     */
    public static function getParams(array $params, string $sort, string $dir = 'desc'): array
    {
        $offset = 0;
        $limit  = self::DEFAULT_LIMIT;
        $page   = 1;

        if (array_key_exists('sort', $params) && is_string($params['sort']) && strlen($params['sort']) > 0) {
            $sort = $params['sort'];
        }

        if (array_key_exists('dir', $params) && in_array($params['dir'], ['asc', 'desc'], true)) {
            $dir = $params['dir'];
        }

        if (array_key_exists('all', $params)) {
            return [
                'offset' => $offset,
                'limit'  => 1_000,
                'page'   => $page,
                'sort'   => $sort,
                'dir'    => $dir,
            ];
        }

        // Query values come from visitors: accept only whole numbers in a bounded range,
        // so that a value like `0.5` or `1e30` cannot reach a division or the database.
        $limit = self::intInRange($params['limit'] ?? null, self::MAX_LIMIT) ?? $limit;

        $requestedOffset = self::intInRange($params['offset'] ?? null, (self::MAX_PAGE - 1) * self::MAX_LIMIT);
        if ($requestedOffset !== null) {
            $offset = $requestedOffset;
            // Round up, as wrapper() does for currentPage: offset 5 with limit 10 is on page 2.
            $page = intdiv($offset + $limit - 1, $limit) + 1;
        }

        $requestedPage = self::intInRange($params['page'] ?? null, self::MAX_PAGE);
        if ($requestedPage !== null) {
            $page   = $requestedPage;
            $offset = ($page - 1) * $limit;
        }

        return [
            'offset' => $offset,
            'limit'  => $limit,
            'page'   => $page,
            'sort'   => $sort,
            'dir'    => $dir,
        ];
    }

    /**
     * @param DoctrinePaginator<T> $paginator
     * @param array<non-empty-string, mixed> $params
     * @param array<non-empty-string, mixed> $filters
     * @return array<non-empty-string, mixed>
     */
    public static function wrapper(DoctrinePaginator $paginator, array $params = [], array $filters = []): array
    {
        $params['count']   = $paginator->count();
        $params['items']   = $paginator->getQuery()->getResult();
        $params['filters'] = $filters;

        $params['currentPage']     = (int) ceil($params['offset'] / $params['limit']) + 1;
        $params['firstPage']       = 1;
        $params['previousPage']    = max($params['currentPage'] - 1, 1);
        $params['lastPage']        = $params['count'] > 0
            ? (int) ceil($params['count'] / $params['limit'])
            : $params['firstPage'];
        $params['isOutOfBounds']   = $params['currentPage'] > $params['lastPage'];
        $params['nextPage']        = min($params['currentPage'] + 1, $params['lastPage']);
        $params['isFirstPage']     = $params['currentPage'] === $params['firstPage'];
        $params['isLastPage']      = $params['currentPage'] === $params['lastPage'];
        $params['hasPreviousPage'] = $params['currentPage'] > $params['firstPage'];
        $params['hasNextPage']     = $params['currentPage'] < $params['lastPage'];
        if ($params['isOutOfBounds']) {
            $params['previousPage'] = max($params['lastPage'], 1);
            $params['hasNextPage']  = false;
            $params['isLastPage']   = true;
        }

        $params['firstOffset']    = 0;
        $params['previousOffset'] = max(0, $params['offset'] - $params['limit']);
        $params['lastOffset']     = ($params['lastPage'] - 1) * $params['limit'];
        $params['nextOffset']     = min($params['offset'] + $params['limit'], $params['lastOffset']);
        if ($params['isOutOfBounds']) {
            $params['previousOffset'] = $params['lastOffset'];
        }

        $params['range'] = 5;
        if ($params['isOutOfBounds']) {
            $params['pages'] = range(
                max(1, $params['lastPage'] - $params['range']),
                min($params['lastPage'], $params['currentPage'] + $params['range'])
            );
        } else {
            $params['pages'] = range(
                max(1, $params['currentPage'] - $params['range']),
                min($params['lastPage'], $params['currentPage'] + $params['range'])
            );
        }

        $params['queryParams'] = [
            'filters' => $params['filters'],
            'offset'  => $params['offset'],
            'limit'   => $params['limit'],
            'sort'    => $params['sort'],
            'dir'     => $params['dir'],
        ];

        return $params;
    }

    /**
     * @return positive-int|null The value as an int from 1 to $max, or null for anything else.
     */
    private static function intInRange(mixed $value, int $max): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]);

        return $int === false ? null : $int;
    }
}
