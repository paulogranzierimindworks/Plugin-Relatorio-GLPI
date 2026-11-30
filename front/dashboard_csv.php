<?php

/**
 * -------------------------------------------------------------------------
 * Relatorio Comercial plugin for GLPI
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 by the Relatorio Comercial plugin team.
 * @license   MIT https://opensource.org/licenses/mit-license.php
 * -------------------------------------------------------------------------
 */

use Glpi\Exception\Http\BadRequestHttpException;
use GlpiPlugin\Relatorioglpicomercial\DashboardColumns;
use GlpiPlugin\Relatorioglpicomercial\DashboardRenderer;
use GlpiPlugin\Relatorioglpicomercial\DashboardReport;
use GlpiPlugin\Relatorioglpicomercial\Report;
use GlpiPlugin\Relatorioglpicomercial\ReportCsv;

Session::checkRight(Report::DASHBOARD_RIGHTNAME, READ);

$filters = DashboardReport::filtersFromRequest($_GET);
$table   = (string) ($_GET['table'] ?? ReportCsv::TABLE_TICKETS);

if (
    !Report::isValidDate($filters['date_start'])
    || !Report::isValidDate($filters['date_end'])
    || $filters['date_start'] > $filters['date_end']
) {
    throw new BadRequestHttpException('Invalid date range');
}

if ($filters['entities_id'] < 0 || ($filters['entities_id'] > 0 && !Session::haveAccessToEntity($filters['entities_id']))) {
    throw new BadRequestHttpException('Invalid entity');
}

if (!in_array($table, [ReportCsv::TABLE_TICKETS, ReportCsv::TABLE_CATEGORIES], true)) {
    throw new BadRequestHttpException('Invalid "table" parameter');
}

$rows = DashboardReport::getRows($filters);
$data = DashboardRenderer::prepareData($rows, $filters['date_start'], $filters['date_end']);

if ($table === ReportCsv::TABLE_TICKETS) {
    // Same rule as the PDF: the columns checked on screen travel in the URL; the
    // saved preference is only the fallback for links without them.
    $visible = isset($_GET['columns']) && is_array($_GET['columns'])
        ? DashboardColumns::sanitize($_GET['columns'])
        : DashboardColumns::getVisibleKeys((int) Session::getLoginUserID());

    return ReportCsv::stream(
        ReportCsv::filename('dashboard-chamados', $filters['date_start'], $filters['date_end']),
        ReportCsv::dashboardTickets($data, $visible)
    );
} else {
    return ReportCsv::stream(
        ReportCsv::filename('dashboard-horas-categorias', $filters['date_start'], $filters['date_end']),
        ReportCsv::dashboardCategories($data)
    );
}
