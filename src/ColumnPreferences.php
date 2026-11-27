<?php

/**
 * -------------------------------------------------------------------------
 * Relatorio Comercial plugin for GLPI
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 by the Relatorio Comercial plugin team.
 * @license   MIT https://opensource.org/licenses/mit-license.php
 * -------------------------------------------------------------------------
 */

namespace GlpiPlugin\Relatorioglpicomercial;

use Config;

/**
 * Columns of a report table and which of them each user chose to see. The
 * choice is stored per user in glpi_configs (one comma-separated list of column
 * keys under the subclass' CONTEXT), so it follows the user across browsers and
 * needs no table of its own.
 *
 * Subclasses provide the catalog (getCatalog()) and its groups (getGroups());
 * every catalog entry carries at least label, group, field, class, default and
 * source, and may carry more keys for its own template.
 */
abstract class ColumnPreferences
{
    /** glpi_configs context holding the choices, one entry per user. */
    public const CONTEXT = '';

    /**
     * @return array<string, array{label: string, group: string, field: string, class: string, default: bool, source: string, ...}> column key => definition, in display order
     */
    abstract public static function getCatalog(): array;

    /**
     * @return array<string, string> group key => label, in the order shown by the column picker
     */
    abstract public static function getGroups(): array;

    /**
     * @return list<string>
     */
    public static function getDefaultKeys(): array
    {
        return array_keys(array_filter(
            static::getCatalog(),
            static fn (array $column): bool => (bool) $column['default']
        ));
    }

    /**
     * Keeps only known keys, without duplicates, in catalog order. An empty
     * result falls back to the default columns: a table with no column at all
     * is never what the user wants.
     *
     * @param array<mixed> $keys
     * @return list<string>
     */
    public static function sanitize(array $keys): array
    {
        $wanted = array_flip(array_filter($keys, 'is_string'));
        $valid  = array_values(array_filter(
            array_keys(static::getCatalog()),
            static fn (string $key): bool => isset($wanted[$key])
        ));

        return $valid !== [] ? $valid : static::getDefaultKeys();
    }

    /**
     * @return list<string>
     */
    public static function getVisibleKeys(int $users_id): array
    {
        if ($users_id <= 0) {
            return static::getDefaultKeys();
        }

        $stored = Config::getConfigurationValue(self::context(), self::configName($users_id));
        if (!is_string($stored) || $stored === '') {
            return static::getDefaultKeys();
        }

        return static::sanitize(explode(',', $stored));
    }

    /**
     * @param array<mixed> $keys
     * @return list<string> the keys actually stored
     */
    public static function save(int $users_id, array $keys): array
    {
        $keys = static::sanitize($keys);

        if ($users_id > 0) {
            Config::setConfigurationValues(self::context(), [self::configName($users_id) => implode(',', $keys)]);
        }

        return $keys;
    }

    public static function reset(int $users_id): void
    {
        if ($users_id > 0) {
            Config::deleteConfigurationValues(self::context(), [self::configName($users_id)]);
        }
    }

    /**
     * Catalog entries flagged with the user's choice, ready for the template.
     *
     * @param list<string> $visible_keys
     * @return list<array{key: string, label: string, group: string, field: string, class: string, default: bool, source: string, visible: bool, ...}>
     */
    public static function describe(array $visible_keys): array
    {
        $columns = [];
        foreach (static::getCatalog() as $key => $column) {
            $column['key']     = (string) $key;
            $column['visible'] = in_array($key, $visible_keys, true);
            $columns[]         = $column;
        }

        return $columns;
    }

    private static function context(): string
    {
        $context = static::CONTEXT;

        return is_string($context) ? $context : '';
    }

    private static function configName(int $users_id): string
    {
        return 'columns_' . $users_id;
    }
}
