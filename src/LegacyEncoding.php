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

/**
 * GLPI 10 HTML-encoded every value of $_POST (`<` became `&#60;`) before it
 * reached the database, and GLPI 11 no longer does: values saved while the
 * plugin ran on GLPI 10 are still encoded after the upgrade, new ones are not.
 * This repairs the old ones when they are read.
 */
final class LegacyEncoding
{
    private const ENTITIES = [
        '&#38;' => '&',
        '&#60;' => '<',
        '&#62;' => '>',
        '&#34;' => '"',
        '&#39;' => "'",
    ];

    /**
     * Decodes a value that was HTML-encoded by GLPI 10. A value holding a
     * literal "<" was never encoded (it would have been "&#60;"), so it is
     * returned untouched; that also keeps repairing idempotent.
     */
    public static function repair(string $value): string
    {
        if (str_contains($value, '<') || !str_contains($value, '&#')) {
            return $value;
        }

        return strtr($value, self::ENTITIES);
    }
}
