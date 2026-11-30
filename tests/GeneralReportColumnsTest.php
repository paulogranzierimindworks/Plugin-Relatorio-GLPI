<?php

/**
 * -------------------------------------------------------------------------
 * Relatorio Comercial plugin for GLPI
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2026 by the Relatorio Comercial plugin team.
 * @license   MIT https://opensource.org/licenses/mit-license.php
 * -------------------------------------------------------------------------
 */

namespace GlpiPlugin\Relatorioglpicomercial\Tests;

use GlpiPlugin\Relatorioglpicomercial\DashboardColumns;
use GlpiPlugin\Relatorioglpicomercial\GeneralReportColumns;
use GlpiPlugin\Relatorioglpicomercial\ReportPdf;
use GlpiPlugin\Relatorioglpicomercial\ReportRenderer;
use PHPUnit\Framework\TestCase;

class GeneralReportColumnsTest extends TestCase
{
    public function testDefaultsAreTheColumnsTheReportAlwaysShowed(): void
    {
        $this->assertSame(
            ['cliente', 'contratadas', 'trabalhadas', 'consumo', 'barra'],
            GeneralReportColumns::getDefaultKeys()
        );
    }

    public function testSanitizeKeepsKnownKeysInCatalogOrder(): void
    {
        $this->assertSame(
            ['cliente', 'contrato', 'consumo'],
            GeneralReportColumns::sanitize(['consumo', 'contrato', 'id', 'cliente', 'cliente', 7])
        );
        $this->assertSame(GeneralReportColumns::getDefaultKeys(), GeneralReportColumns::sanitize(['bogus']));
    }

    public function testContractTypeColumnIsOptionalAndSortable(): void
    {
        $this->assertNotContains('tipo', GeneralReportColumns::getDefaultKeys());

        $data = ReportRenderer::prepareGeneralData([[
            'entities_id'       => 1,
            'nome'              => 'Cliente A',
            'tipo_contrato'     => 'Banco de Horas',
            'horas_contratadas' => 10.0,
            'horas_trabalhadas' => 8.5,
            'percentual'        => 85.0,
        ]], '2026-11-01', '2026-11-30');

        $this->assertSame('Banco de Horas', $data['rows'][0]['tipo_contrato']);
        $this->assertSame('banco de horas', $data['rows'][0]['tipo_contrato_sort']);
    }

    public function testEveryColumnPointsAtPreparedData(): void
    {
        $data = ReportRenderer::prepareGeneralData([[
            'entities_id'       => 1,
            'nome'              => 'Cliente A',
            'contrato'          => '',
            'contrato_nome'     => 'Contrato Único',
            'horas_contratadas' => 10.0,
            'horas_trabalhadas' => 8.5,
            'percentual'        => 85.0,
        ]], '2026-11-01', '2026-11-30');
        $row = $data['rows'][0];

        $groups = GeneralReportColumns::getGroups();
        foreach (GeneralReportColumns::getCatalog() as $key => $column) {
            $this->assertArrayHasKey($column['group'], $groups, $key);
            $this->assertArrayHasKey($column['field'], $row, $key);
            $this->assertArrayHasKey($column['sort'], $row, $key);
            if ($column['total'] !== '') {
                $this->assertArrayHasKey($column['total'], $data, $key);
            }
        }
        $this->assertSame('Contrato Único', $row['contrato_nome']);
    }

    public function testPrepareFillsContractWhenRowsAreSummedPerEntity(): void
    {
        $data = ReportRenderer::prepareGeneralData([[
            'entities_id'       => 1,
            'nome'              => 'Cliente A',
            'horas_contratadas' => 0.0,
            'horas_trabalhadas' => 0.0,
            'percentual'        => 0.0,
        ]], '2026-11-01', '2026-11-30');

        $this->assertSame('', $data['rows'][0]['contrato']);
        $this->assertSame('', $data['rows'][0]['contrato_nome']);
    }

    public function testPdfLeavesTheBarOutAndFillsTheWidth(): void
    {
        $columns = ReportPdf::generalPdfColumns(['cliente', 'contrato', 'consumo', 'barra']);

        $this->assertSame(['cliente', 'contrato', 'consumo'], array_column($columns, 'key'));
        $this->assertEqualsWithDelta(100.0, array_sum(array_map('floatval', array_column($columns, 'width'))), 0.05);
        $this->assertSame(['left', 'left', 'center'], array_column($columns, 'align'));
    }

    public function testPdfNeverEndsUpWithoutColumns(): void
    {
        $this->assertSame(['cliente'], array_column(ReportPdf::generalPdfColumns(['barra']), 'key'));
    }

    public function testEachReportKeepsItsOwnPreference(): void
    {
        $this->assertNotSame(DashboardColumns::CONTEXT, GeneralReportColumns::CONTEXT);
        $this->assertNotSame('', GeneralReportColumns::CONTEXT);
    }
}
