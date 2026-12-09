<?php

declare(strict_types=1);

namespace Light\App\Helper;

use RuntimeException;

use function is_array;
use function is_string;
use function sprintf;

/**
 * Reads string values from the merged application config, so that factories
 * fail with a message that names the config key instead of a TypeError.
 */
final class ConfigValue
{
    /**
     * @return non-empty-string
     * @throws RuntimeException When the value is missing, empty or not a string.
     */
    public static function requiredString(mixed $config, string $section, string $key): string
    {
        $value = self::optionalString($config, $section, $key);
        if ($value === null) {
            throw new RuntimeException(sprintf(
                'Config key "%s.%s" must be a non-empty string. Check config/autoload/local.php.',
                $section,
                $key
            ));
        }

        return $value;
    }

    /**
     * Returns null when the value is missing, empty or not a string, for example
     * `false` from a realpath() call on a path that does not exist.
     *
     * @return non-empty-string|null
     */
    public static function optionalString(mixed $config, string $section, string $key): ?string
    {
        if (! is_array($config) || ! isset($config[$section]) || ! is_array($config[$section])) {
            return null;
        }

        $value = $config[$section][$key] ?? null;
        if (! is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }
}
