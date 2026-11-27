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

    public function testGeneralReportSplitsContractAndUsesDecimalComma(): void
    {
        $data = ReportRenderer::prepareGeneralData([
            ['entities_id' => 1, 'nome' => 'Acme', 'contrato' => 'Suporte', 'horas_contratadas' => 1.0, 'horas_trabalhadas' => 12.5, 'percentual' => 1250.0],
            ['entities_id' => 2, 'nome' => 'Beta', 'contrato' => '', 'horas_contratadas' => 10.0, 'horas_trabalhadas' => 2.5, 'percentual' => 25.0],
        ], '2026-11-01', '2026-11-30');

        $table = ReportCsv::generalRows($data);

        $this->assertCount(5, $table['headers']);
        $this->assertSame(['Acme', 'Suporte', '01:00', '12:30', '1250,0'], $table['rows'][0]);
        $this->assertSame(['Beta', '', '10:00', '02:30', '25,0'], $table['rows'][1]);
        $this->assertSame(['Total', '', '11:00', '15:00', '136,4'], $table['rows'][2]);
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
