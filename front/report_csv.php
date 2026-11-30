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
use GlpiPlugin\Relatorioglpicomercial\GeneralReportColumns;
use GlpiPlugin\Relatorioglpicomercial\Report;
use GlpiPlugin\Relatorioglpicomercial\ReportCsv;
use GlpiPlugin\Relatorioglpicomercial\ReportRenderer;

Session::checkRight(Report::RIGHTNAME, READ);

$tipo       = (string) ($_GET['tipo'] ?? '');
$table      = (string) ($_GET['table'] ?? ReportCsv::TABLE_TICKETS);
$date_start = (string) ($_GET['date_start'] ?? '');
$date_end   = (string) ($_GET['date_end'] ?? '');

if (!Report::isValidDate($date_start) || !Report::isValidDate($date_end) || $date_start > $date_end) {
    throw new BadRequestHttpException('Invalid date range');
}

if ($tipo === 'cliente') {
    $entities_id = (int) ($_GET['entities_id'] ?? 0);
    if (!Report::entityExists($entities_id)) {
        throw new BadRequestHttpException('Invalid entity');
    }

    $tickets    = Report::getTicketsForEntity($entities_id, $date_start, $date_end);
    $categories = Report::getHoursByCategory($tickets);
    $entity     = Entity::getById($entities_id)->fields;
    $data       = ReportRenderer::prepareClientData($entity, $tickets, $categories, $date_start, $date_end);

    if ($table === ReportCsv::TABLE_TICKETS) {
        return ReportCsv::stream(
            ReportCsv::filename('relatorio-comercial-chamados-' . $entities_id, $date_start, $date_end),
            ReportCsv::clientTickets($data)
        );
    } elseif ($table === ReportCsv::TABLE_CATEGORIES) {
        return ReportCsv::stream(
            ReportCsv::filename('relatorio-comercial-categorias-' . $entities_id, $date_start, $date_end),
            ReportCsv::clientCategories($data)
        );
    } else {
        throw new BadRequestHttpException('Invalid "table" parameter');
    }
} elseif ($tipo === 'geral') {
    $rows = Report::getGeneralReport(
        $date_start,
        $date_end,
        true,
        true,
        ($_GET['include_deleted'] ?? '') === '1',
        ($_GET['include_templates'] ?? '') === '1',
        max(0, (int) ($_GET['contracttypes_id'] ?? 0))
    );
    $data = ReportRenderer::prepareGeneralData($rows, $date_start, $date_end);

    // Same rule as the PDF: the columns checked on screen travel in the URL; the
    // saved preference is only the fallback for links without them.
    $visible = isset($_GET['columns']) && is_array($_GET['columns'])
        ? GeneralReportColumns::sanitize($_GET['columns'])
        : GeneralReportColumns::getVisibleKeys((int) Session::getLoginUserID());

    return ReportCsv::stream(
        ReportCsv::filename('relatorio-horas-por-cliente', $date_start, $date_end),
        ReportCsv::generalRows($data, $visible)
    );
} else {
    throw new BadRequestHttpException('Invalid "tipo" parameter');
}
