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

use Plugin;

/**
 * Mindworks visual identity shared by the PDFs: the palette of the report
 * template (docs/email_tamplates) and the logo, recolored on demand.
 */
final class Brand
{
    /** @var array{0: int, 1: int, 2: int} #000e27, background of the cover. */
    public const NAVY = [0, 14, 39];
    /** @var array{0: int, 1: int, 2: int} #005295, titles and the logo. */
    public const BLUE = [0, 82, 149];
    /** @var array{0: int, 1: int, 2: int} #6be3f7, the "circuit" accent line. */
    public const CYAN = [107, 227, 247];
    /** @var array{0: int, 1: int, 2: int} #031c49, end of the logo band's gradient. */
    public const BAND_END = [3, 28, 73];

    /** Width / height of the logo's viewBox. */
    public const LOGO_RATIO = 204.721 / 28.571;

    private const LOGO_FILE  = '/templates/pdf/attachment/mindworks-logo.svg';
    private const LOGO_COLOR = '#005295';

    private static ?string $logo = null;

    /**
     * The logo's SVG in the given color, or '' when the file is missing (a
     * missing logo must never break a PDF).
     */
    public static function logoSvg(string $color = self::LOGO_COLOR): string
    {
        if (self::$logo === null) {
            $dir = Plugin::getPhpDir('relatorioglpicomercial');
            /** @phpstan-ignore theCodingMachineSafe.function (a missing logo must not break the PDF) */
            $svg        = $dir !== false ? @file_get_contents($dir . self::LOGO_FILE) : false;
            self::$logo = $svg === false ? '' : $svg;
        }

        return self::$logo === '' ? '' : str_replace(self::LOGO_COLOR, $color, self::$logo);
    }
}
