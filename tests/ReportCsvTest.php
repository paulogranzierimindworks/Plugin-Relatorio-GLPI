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

use GlpiPlugin\Relatorioglpicomercial\ReportCsv;
use GlpiPlugin\Relatorioglpicomercial\ReportRenderer;
use PHPUnit\Framework\TestCase;

class ReportCsvTest extends TestCase
{
    public function testCsvIsExcelFriendly(): void
    {
        $csv = ReportCsv::toCsv(['Cliente', 'Horas'], [['Acme; Ltda', '01:30'], ['Diz "oi"', '']]);

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertSame(
            "Cliente;Horas\r\n\"Acme; Ltda\";01:30\r\n\"Diz \"\"oi\"\"\";\r\n",
            substr($csv, 3)
        );
    }

    public function testFormulasAreNeutralized(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", ReportCsv::sanitizeCell('=HYPERLINK("x")'));
        $this->assertSame("'+1", ReportCsv::sanitizeCell('+1'));
        $this->assertSame("'@SUM(A1)", ReportCsv::sanitizeCell('@SUM(A1)'));
        $this->assertSame("'-2+3", ReportCsv::sanitizeCell('-2+3'));
        $this->assertSame('-', ReportCsv::sanitizeCell('-'));
        $this->assertSame('', ReportCsv::sanitizeCell(''));
        $this->assertSame('Servidor', ReportCsv::sanitizeCell('Servidor'));
    }

    /**
     * @return array<string, mixed>
     */
    private function generalData(): array
    {
        return ReportRenderer::prepareGeneralData([
            ['entities_id' => 1, 'nome' => 'Acme', 'contrato' => 'Suporte', 'contrato_nome' => 'Suporte', 'horas_contratadas' => 1.0, 'horas_trabalhadas' => 12.5, 'percentual' => 1250.0],
            ['entities_id' => 1, 'nome' => 'Acme', 'contrato' => 'Projeto', 'contrato_nome' => 'Projeto', 'horas_contratadas' => 0.0, 'horas_trabalhadas' => 12.5, 'percentual' => 100.0],
            ['entities_id' => 2, 'nome' => 'Beta', 'contrato_nome' => 'Mensal', 'horas_contratadas' => 10.0, 'horas_trabalhadas' => 2.5, 'percentual' => 25.0],
        ], '2026-11-01', '2026-11-30');
    }

    public function testGeneralReportWithDefaultColumns(): void
    {
        // The consumption bar is a default column, but it only exists on screen.
        $table = ReportCsv::generalRows($this->generalData(), ['cliente', 'contratadas', 'trabalhadas', 'consumo', 'barra']);

        $this->assertSame(['Cliente', 'Contratadas', 'Trabalhadas', 'Consumo (%)'], $table['headers']);
        $this->assertSame(['Acme — Suporte', '01:00', '12:30', '1250,0'], $table['rows'][0]);
        $this->assertSame(['Acme — Projeto', '00:00', '12:30', '100,0'], $table['rows'][1]);
        $this->assertSame(['Beta', '10:00', '02:30', '25,0'], $table['rows'][2]);
        $this->assertSame(['Total', '11:00', '15:00', '136,4'], $table['rows'][3]);
    }

    public function testGeneralReportWithContractColumn(): void
    {
        $table = ReportCsv::generalRows($this->generalData(), ['cliente', 'contrato', 'consumo']);

        $this->assertSame(['Cliente', 'Contrato', 'Consumo (%)'], $table['headers']);
        $this->assertSame(['Acme', 'Suporte', '1250,0'], $table['rows'][0]);
        $this->assertSame(['Beta', 'Mensal', '25,0'], $table['rows'][2]);
        $this->assertSame(['Total', '', '136,4'], $table['rows'][3]);
    }

    public function testGeneralReportFallsBackWhenOnlyTheBarIsChosen(): void
    {
        $table = ReportCsv::generalRows($this->generalData(), ['barra']);

        $this->assertSame(['Cliente', 'Contratadas', 'Trabalhadas', 'Consumo (%)'], $table['headers']);
    }

    public function testDashboardTicketsFollowTheChosenColumns(): void
    {
        $data = [
            'rows' => [
                ['id' => 7, 'titulo' => 'Backup', 'periodo_fmt' => '01:00:00'],
            ],
            'total_periodo_fmt' => '01:00:00',
        ];

        // Catalog order wins over the order the keys were given in.
        $table = ReportCsv::dashboardTickets($data, ['periodo', 'id', 'titulo']);

        $this->assertSame(['ID', 'Título Chamado', 'Horas Apontadas Período'], $table['headers']);
        $this->assertSame(['7', 'Backup', '01:00:00'], $table['rows'][0]);
        $this->assertSame(['Total', '', '01:00:00'], $table['rows'][1]);
    }

    public function testFilename(): void
    {
        $this->assertSame(
            'dashboard-chamados_2026-11-01_2026-11-30.csv',
            ReportCsv::filename('dashboard-chamados', '2026-11-01', '2026-11-30')
        );
        $this->assertSame('a-b_2026-11-01_2026-11-30.csv', ReportCsv::filename('a/b', '2026-11-01', '2026-11-30'));
    }
}
