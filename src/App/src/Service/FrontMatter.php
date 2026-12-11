<?php

declare(strict_types=1);

namespace Light\App\Service;

use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

use function is_array;
use function is_string;
use function preg_match;
use function trim;

/**
 * Splits a Markdown file's leading `---` YAML front matter block from its body.
 */
final class FrontMatter
{
    /**
     * @return array{meta: array<string, mixed>, body: string}
     */
    public static function parse(string $raw): array
    {
        if (preg_match('/\A---\r?\n(.*?)\r?\n---\r?\n?(.*)\z/s', $raw, $matches) !== 1) {
            return ['meta' => [], 'body' => trim($raw)];
        }

        // Authors write the front matter by hand. Invalid YAML, or YAML that is not a map,
        // gives no metadata: the page still renders, with the defaults from the database.
        try {
            $meta = Yaml::parse($matches[1]);
        } catch (ParseException) {
            $meta = null;
        }

        $fields = [];
        if (is_array($meta)) {
            foreach ($meta as $key => $value) {
                if (is_string($key)) {
                    $fields[$key] = $value;
                }
            }
        }

        return ['meta' => $fields, 'body' => trim($matches[2])];
    }
}
