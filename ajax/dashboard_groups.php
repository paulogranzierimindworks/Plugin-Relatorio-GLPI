<?php

/**
 * -------------------------------------------------------------------------
 * Relatorio Comercial plugin for GLPI
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 by the Relatorio Comercial plugin team.
 * @license   MIT https://opensource.org/licenses/mit-license.php
 * -------------------------------------------------------------------------
 */

use GlpiPlugin\Relatorioglpicomercial\DashboardReport;
use GlpiPlugin\Relatorioglpicomercial\Report;

header('Content-Type: text/html; charset=UTF-8');
Html::header_nocache();

Session::checkRight(Report::DASHBOARD_RIGHTNAME, READ);

// Re-renders the group dropdown restricted to the selected entity whenever
// the entity changes on the dashboard filter form.
DashboardReport::showGroupDropdown(
    (int) ($_POST['entities_id'] ?? 0),
    DashboardReport::sanitizeIds($_POST['groups_id'] ?? [])
);
