<?php

/**
 * -------------------------------------------------------------------------
 * Relatorio Comercial plugin for GLPI
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 by the Relatorio Comercial plugin team.
 * @license   MIT https://opensource.org/licenses/mit-license.php
 * -------------------------------------------------------------------------
 */

include('../../../inc/includes.php');

use GlpiPlugin\Relatorioglpicomercial\Report;

Session::checkRight('profile', UPDATE);

$profiles_id = (int) ($_POST['id'] ?? 0);

if (isset($_POST['update'])) {
    // Html::showCheckbox() always posts a hidden "0" before each checkbox
    // (zero_on_empty), so the field is always set: check its value, not isset().
    $rights = (!empty($_POST['right_read']) ? READ : 0)
        | (!empty($_POST['right_update']) ? UPDATE : 0);
    ProfileRight::updateProfileRights($profiles_id, [
        Report::RIGHTNAME           => $rights,
        Report::DASHBOARD_RIGHTNAME => !empty($_POST['right_dashboard']) ? READ : 0,
    ]);
}

Html::back();
