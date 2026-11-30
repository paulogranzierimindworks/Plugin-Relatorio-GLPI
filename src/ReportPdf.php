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

use Glpi\Application\View\TemplateRenderer;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use TCPDF;

/**
 * Builds the downloadable A4 portrait reports.
 *
 * Data and formatting come from ReportRenderer so the PDF and the on-screen
 * preview never drift apart; only the markup differs, because the preview
 * targets a browser and the PDF targets TCPDF's much narrower HTML support.
 */
class ReportPdf
{
    private const EYEBROW = 'Relatório Comercial';

    private const COLOR_INFO  = '#185fa5';
    private const COLOR_WARN  = '#b7791f';
    private const COLOR_OK    = '#0F6E56';
    private const COLOR_ALERT = '#c0392b';

    /** Relative width of each dashboard ticket column in the PDF. */
    private const DEFAULT_WEIGHT = 10;
    /** Relative widths of the general report columns in the PDF. */
    private const GENERAL_COLUMN_WEIGHTS = [
        'cliente'     => 40,
        'contrato'    => 24,
        'tipo'        => 18,
        'contratadas' => 12,
        'trabalhadas' => 12,
        'consumo'     => 12,
    ];

    private const COLUMN_WEIGHTS = [
        'id'                => 5,
        'tipo'              => 8,
        'entidade'          => 14,
        'solicitante'       => 13,
        'grupo_solicitante' => 13,
        'categoria'         => 14,
        'analista'          => 13,
        'grupo_atribuido'   => 13,
        'titulo'            => 26,
        'prioridade'        => 8,
        'prioridade_glpi'   => 8,
        'impacto'           => 8,
        'origem'            => 11,
        'localizacao'       => 13,
        'status'            => 9,
        'abertura'          => 14,
        'atualizacao'       => 14,
        'tempo_atendimento' => 14,
        'solucao'           => 14,
        'tempo_solucao'     => 14,
        'fechamento'        => 14,
        'horas_previstas'   => 9,
        'sla_atendimento'   => 9,
        'sla'               => 9,
        'nota'              => 5,
    ];

    public static function streamClientReport(
        array $entity,
        array $tickets,
        array $categories,
        string $date_start,
        string $date_end
    ): Response {
        $pdf = self::buildClientReport($entity, $tickets, $categories, $date_start, $date_end);

        return self::download($pdf, 'relatorio-comercial-sla-' . $entity['id'] . '.pdf');
    }

    /**
     * "Relatório Comercial SLA" with the Mindworks chrome: KPI cards, the SLA
     * and ticket-type donuts, the ticket table (with its SLA situation) and
     * the hours per category.
     */
    public static function buildClientReport(
        array $entity,
        array $tickets,
        array $categories,
        string $date_start,
        string $date_end
    ): BrandReportPdfDocument {
        $data = ReportRenderer::prepareClientData($entity, $tickets, $categories, $date_start, $date_end);

        $heading = (string) ($entity['name'] ?? '');
        $pdf     = new BrandReportPdfDocument(
            self::EYEBROW . ' · SLA',
            $heading !== '' ? $heading : 'Cliente',
            self::formatPeriod($data),
            $data['generated_at']
        );

        $pdf->drawSummaryCards([
            ['label' => 'Chamados', 'value' => (string) count($tickets)],
            ['label' => 'Horas', 'value' => $data['total_trabalhado_formatado']],
            ['label' => 'SLA', 'value' => $data['sla_percentual_fmt'] . '%', 'color' => $data['sla_cor']],
            ['label' => 'Violações', 'value' => (string) $data['violacoes'], 'color' => $data['violacoes_cor']],
        ]);

        $pdf->drawDonutPanels(self::clientPanels($tickets));

        $pdf->writeBody(
            TemplateRenderer::getInstance()->render('@relatorioglpicomercial/pdf/report_client.html.twig', $data)
        );

        return $pdf;
    }

    /**
     * @param list<string>|null $visible column keys, see GeneralReportColumns (null: the defaults)
     */
    public static function streamGeneralReport(array $rows, string $date_start, string $date_end, ?array $visible = null): Response
    {
        return self::download(
            self::buildGeneralReport($rows, $date_start, $date_end, $visible),
            'relatorio-horas-por-cliente.pdf'
        );
    }

    /**
     * "Horas por Cliente" with the Mindworks chrome: KPI cards and the
     * contracted x worked hours of each client, in the columns the user
     * picked on screen.
     *
     * @param list<string>|null $visible column keys, see GeneralReportColumns (null: the defaults)
     */
    public static function buildGeneralReport(array $rows, string $date_start, string $date_end, ?array $visible = null): BrandReportPdfDocument
    {
        $data = ReportRenderer::prepareGeneralData($rows, $date_start, $date_end);

        $pdf = new BrandReportPdfDocument(
            self::EYEBROW,
            'Horas por Cliente',
            self::formatPeriod($data),
            $data['generated_at']
        );

        $pdf->drawSummaryCards([
            ['label' => 'Clientes', 'value' => (string) count($rows)],
            ['label' => 'Contratadas', 'value' => $data['total_contratadas_fmt']],
            ['label' => 'Trabalhadas', 'value' => $data['total_trabalhadas_fmt']],
            [
                'label' => 'Consumo',
                'value' => $data['total_percentual_fmt'] . '%',
                'color' => ReportRenderer::usageColor((float) $data['total_percentual']),
            ],
        ]);

        $pdf->writeBody(
            TemplateRenderer::getInstance()->render(
                '@relatorioglpicomercial/pdf/report_general.html.twig',
                $data + ['columns' => self::generalPdfColumns($visible ?? GeneralReportColumns::getDefaultKeys())]
            )
        );

        return $pdf;
    }

    /**
     * Donuts of the client report: solution SLA and ticket type.
     *
     * @param list<array<string, mixed>> $tickets rows from Report::getTicketsForEntity()
     * @return list<array{title: string, caption: string, series: list<array{label: string, value: int, pct: string, color: string}>}>
     */
    public static function clientPanels(array $tickets): array
    {
        $sla  = ['No prazo' => 0, 'Violado' => 0];
        $tipo = ['Requisição' => 0, 'Incidente' => 0];
        foreach ($tickets as $ticket) {
            $sla[($ticket['situacao'] ?? '') === 'Violação' ? 'Violado' : 'No prazo']++;
            $tipo[($ticket['tipo'] ?? '') === 'Incidente' ? 'Incidente' : 'Requisição']++;
        }

        $series = static fn (array $counts, array $colors): array => $tickets === []
            ? []
            : DashboardRenderer::series($counts, $colors);

        return [
            [
                'title'   => 'SLA de Solução',
                'caption' => 'chamados',
                'series'  => $series($sla, ['No prazo' => '#15803d', 'Violado' => self::COLOR_ALERT]),
            ],
            [
                'title'   => 'Tipo do Chamado',
                'caption' => 'chamados',
                'series'  => $series($tipo, ['Requisição' => '#005295', 'Incidente' => '#6be3f7']),
            ],
        ];
    }

    /**
     * "Dashboard de Chamados" in landscape: the ticket table can hold dozens of
     * columns, so it gets the wider page. The ticket columns are the ones the
     * user picked on screen.
     *
     * @param list<array<string, mixed>> $rows    rows from DashboardReport::getRows()
     * @param list<string>               $visible column keys, see DashboardColumns
     */
    public static function streamDashboardReport(array $rows, string $date_start, string $date_end, array $visible): Response
    {
        return self::download(
            self::buildDashboardReport($rows, $date_start, $date_end, $visible),
            'dashboard-chamados.pdf'
        );
    }

    /**
     * The PDF as a download response. GLPI 11 runs the front scripts inside a
     * Symfony controller, so a script hands its response back (`return ...`)
     * instead of letting TCPDF write headers and bytes by itself.
     */
    private static function download(TCPDF $pdf, string $filename): Response
    {
        return new Response($pdf->Output($filename, 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename),
            'Cache-Control'       => 'private, must-revalidate',
        ]);
    }

    /**
     * @param list<array<string, mixed>> $rows    rows from DashboardReport::getRows()
     * @param list<string>               $visible column keys, see DashboardColumns
     */
    public static function buildDashboardReport(array $rows, string $date_start, string $date_end, array $visible): BrandReportPdfDocument
    {
        $data = DashboardRenderer::prepareData($rows, $date_start, $date_end);

        $pdf = new BrandReportPdfDocument(
            self::EYEBROW,
            'Dashboard de Chamados',
            self::formatPeriod($data),
            $data['generated_at'],
            'L'
        );

        $pdf->drawSummaryCards(self::dashboardCards($data));

        $pdf->drawDonutPanels([
            ['title' => 'SLA Atendimento', 'caption' => 'chamados', 'series' => $data['sla_atendimento_series']],
            ['title' => 'SLA Solução', 'caption' => 'chamados', 'series' => $data['sla_series']],
            ['title' => 'Tipo do Chamado', 'caption' => 'chamados', 'series' => $data['tipo_series']],
        ]);

        $columns = self::pdfColumns($visible);

        $pdf->writeBody(
            TemplateRenderer::getInstance()->render(
                '@relatorioglpicomercial/pdf/report_dashboard.html.twig',
                $data + [
                    'columns'   => $columns,
                    'font_size' => self::dashboardFontSize(count($columns)),
                ]
            )
        );

        return $pdf;
    }

    /**
     * KPI cards of the dashboard, shared with the email attachment.
     *
     * @param array<string, mixed> $data DashboardRenderer::prepareData() output
     * @return list<array{label: string, value: string, color?: string}>
     */
    public static function dashboardCards(array $data): array
    {
        $kpis = $data['kpis'];

        return [
            ['label' => 'Total', 'value' => (string) $kpis['total']],
            ['label' => 'Em atendimento', 'value' => (string) $kpis['em_atendimento'], 'color' => self::COLOR_INFO],
            ['label' => 'Pendente', 'value' => (string) $kpis['pendente'], 'color' => self::COLOR_WARN],
            ['label' => 'Fechado', 'value' => (string) $kpis['fechado'], 'color' => self::COLOR_OK],
            ['label' => 'SLA violado', 'value' => (string) $kpis['violado'], 'color' => self::COLOR_ALERT],
            ['label' => 'SLA no prazo', 'value' => (string) $kpis['no_prazo'], 'color' => self::COLOR_OK],
            ['label' => 'Satisfação', 'value' => $data['media_satisfacao']],
        ];
    }

    /**
     * The visible columns of the ticket table with the width (percentage of the
     * table) and alignment the PDF needs. Widths follow the typical content
     * length of each column so titles get room and IDs do not.
     *
     * @param list<string> $visible
     * @return list<array{key: string, label: string, field: string, width: string, align: string}>
     */
    public static function pdfColumns(array $visible): array
    {
        $columns = array_values(array_filter(
            DashboardColumns::describe($visible),
            static fn (array $column): bool => $column['visible']
        ));

        $weights = array_map(
            static fn (array $column): int => self::COLUMN_WEIGHTS[$column['key']] ?? self::DEFAULT_WEIGHT,
            $columns
        );
        $total = array_sum($weights);

        $result = [];
        foreach ($columns as $index => $column) {
            $result[] = [
                'key'   => $column['key'],
                'label' => $column['label'],
                'field' => $column['field'],
                'width' => number_format(($weights[$index] / $total) * 100, 2, '.', '') . '%',
                'align' => str_contains($column['class'], 'rgc-left') ? 'left' : 'center',
            ];
        }

        return $result;
    }

    /**
     * The visible columns of the general report with their PDF width
     * (percentage of the table) and alignment. The consumption bar is a
     * screen-only visual and never goes to the PDF.
     *
     * @param list<string> $visible
     * @return list<array{key: string, label: string, field: string, width: string, align: string}>
     */
    public static function generalPdfColumns(array $visible): array
    {
        $columns = array_values(array_filter(
            GeneralReportColumns::describe($visible),
            static fn (array $column): bool => $column['visible'] && $column['key'] !== 'barra'
        ));
        if ($columns === []) {
            $columns = array_values(array_filter(
                GeneralReportColumns::describe(['cliente']),
                static fn (array $column): bool => $column['visible']
            ));
        }

        $weights = array_map(
            static fn (array $column): int => self::GENERAL_COLUMN_WEIGHTS[$column['key']] ?? 16,
            $columns
        );
        $total = array_sum($weights);

        $result = [];
        foreach ($columns as $index => $column) {
            $result[] = [
                'key'   => $column['key'],
                'label' => $column['label'],
                'field' => $column['field'],
                'width' => number_format(($weights[$index] / $total) * 100, 2, '.', '') . '%',
                'align' => ($column['sort_type'] ?? '') === 'text' ? 'left' : 'center',
            ];
        }

        return $result;
    }

    public static function dashboardFontSize(int $columns): float
    {
        return match (true) {
            $columns <= 8  => 8.0,
            $columns <= 14 => 7.0,
            $columns <= 22 => 6.0,
            default        => 5.5,
        };
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function formatPeriod(array $data): string
    {
        return $data['date_start_fmt'] . ' – ' . $data['date_end_fmt'];
    }
}
