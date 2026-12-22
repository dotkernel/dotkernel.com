<?php

declare(strict_types=1);

namespace Light\App\Helper;

use Psr\Http\Message\ServerRequestInterface;

use function explode;
use function is_numeric;
use function str_starts_with;
use function strtolower;
use function substr;
use function trim;

/**
 * Decides if a request asks for the Markdown version of a page.
 *
 * Responses that depend on this decision must send `Vary: Accept`, so that a
 * shared cache does not give the Markdown body to a browser, or the reverse.
 */
final class MarkdownNegotiation
{
    public const MEDIA_TYPE   = 'text/markdown';
    public const CONTENT_TYPE = 'text/markdown; charset=utf-8';
    public const VARY         = 'Accept';

    /**
     * True when the Accept header has a `text/markdown` media range with a quality above 0.
     */
    public static function wantsMarkdown(ServerRequestInterface $request): bool
    {
        foreach (explode(',', $request->getHeaderLine('Accept')) as $range) {
            $parameters = explode(';', $range);
            if (strtolower(trim($parameters[0])) !== self::MEDIA_TYPE) {
                continue;
            }

            $quality = 1.0;
            foreach ($parameters as $index => $parameter) {
                $parameter = strtolower(trim($parameter));
                if ($index > 0 && str_starts_with($parameter, 'q=')) {
                    $value   = trim(substr($parameter, 2));
                    $quality = is_numeric($value) ? (float) $value : 0.0;
                }
            }

            if ($quality > 0.0) {
                return true;
            }
        }

        return false;
    }
}
