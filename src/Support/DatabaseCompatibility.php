<?php

namespace Yarm\Yarm\Support;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DatabaseCompatibility
{
    /**
     * Build a string concatenation expression for the active database.
     *
     * Expressions must be trusted SQL fragments. User input belongs in the
     * query bindings that accompany the returned expression.
     */
    public static function concatenate(array $expressions, ?ConnectionInterface $connection = null): string
    {
        $connection ??= DB::connection();

        if ($connection->getDriverName() === 'sqlite') {
            return '(' . implode(' || ', $expressions) . ')';
        }

        return 'CONCAT(' . implode(', ', $expressions) . ')';
    }

    /**
     * Return portable column metadata with the legacy names expected by the
     * administrative table views.
     *
     * @return array<int, object>
     */
    public static function columns(string $table): array
    {
        return array_map(static function (array $column): object {
            $name = (string) ($column['name'] ?? '');
            $type = (string) ($column['type'] ?? $column['type_name'] ?? '');
            $default = self::normalizeDefault($column['default'] ?? null);

            if (self::isBooleanChoice($name, $type, $default)) {
                $type = "enum('true','false')";
            }

            return (object) [
                'Field' => $name,
                'Type' => $type,
                'Null' => ($column['nullable'] ?? false) ? 'YES' : 'NO',
                'Key' => '',
                'Default' => $default,
                'Extra' => ($column['auto_increment'] ?? false) ? 'auto_increment' : '',
            ];
        }, Schema::getColumns($table));
    }

    private static function normalizeDefault(mixed $default): mixed
    {
        if (!is_string($default)) {
            return $default;
        }

        if (preg_match("/^'(.*)'$/s", $default, $matches) === 1) {
            return str_replace("''", "'", $matches[1]);
        }

        return $default;
    }

    private static function isBooleanChoice(string $name, string $type, mixed $default): bool
    {
        if (strtolower(str_replace(' ', '', $type)) === "enum('true','false')") {
            return true;
        }

        return in_array($name, [
            'enabled',
            'show_auto_completion',
            'show_bookshelf',
            'show_modal_names',
            'check_files',
            'preselected',
            'literature',
            'primarytxt',
        ], true) && ($default === null || in_array($default, ['true', 'false'], true));
    }
}
