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

use CommonGLPI;
use Session;

/**
 * Third entry of the plugin under the Tools menu: the e-mail transmission
 * groups (automatic report sending).
 */
class TransmissionGroupMenu extends CommonGLPI
{
    public static function getMenuName(): string
    {
        return TransmissionGroup::getTypeName(2);
    }

    public static function canView(): bool
    {
        return Session::haveRight(Report::RIGHTNAME, READ);
    }

    public static function getMenuContent(): array|false
    {
        if (!static::canView()) {
            return false;
        }

        $page = '/plugins/relatorioglpicomercial/front/transmissiongroup.php';

        $links = ['search' => $page];

        if (TransmissionGroup::canCreate()) {
            $links['add'] = '/plugins/relatorioglpicomercial/front/transmissiongroup.form.php';
        }

        return [
            'title' => static::getMenuName(),
            'page'  => $page,
            'icon'  => 'ti ti-mail-forward',
            'links' => $links,
        ];
    }
}
