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

use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exports the report tables as CSV files.
 *
 * The values come from the same prepare*Data() methods as the screen and the
 * PDF, so a CSV always shows what the user sees. The files target Excel in
 * pt-BR: UTF-8 with BOM (so accents open correctly), ";" as the separator
 * (the "," is the decimal separator there) and CRLF line endings.
 *
 * Each table*() method returns ['headers' => list<string>, 'rows' => list<list<string>>];
 * the front controllers pick one and pass it to stream().
 */
class ReportCsv
{
    public const DELIMITER = ';';

    public const TABLE_TICKETS    = 'chamados';
    public const TABLE_CATEGORIES = 'categorias';

    /**
     * @param array<string, mixed> $data from ReportRenderer::prepareClientData()
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    public static function clientTickets(array $data): array
    {
        $rows = [];
        foreach ($data['tickets'] as $ticket) {
            $rows[] = [
                (string) $ticket['id'],
                (string) ($ticket['tipo'] ?? ''),
                (string) ($ticket['titulo'] ?? ''),
                (string) ($ticket['categoria'] ?? ''),
                (string) ($ticket['tecnico'] ?? ''),
                (string) $ticket['data_abertura_fmt'],
                (string) $ticket['data_solucao_fmt'],
                (string) $ticket['data_fechamento_fmt'],
                (string) ($ticket['situacao'] ?? ''),
                (string) $ticket['tempo_trabalhado_formatado'],
            ];
        }
        $rows[] = [__('Total', 'relatorioglpicomercial'), '', '', '', '', '', '', '', '', (string) $data['total_trabalhado_formatado']];

        return [
            'headers' => [
                __('ID', 'relatorioglpicomercial'),
                __('Tipo', 'relatorioglpicomercial'),
                __('Título', 'relatorioglpicomercial'),
                __('Categoria', 'relatorioglpicomercial'),
                __('Analista', 'relatorioglpicomercial'),
                __('Abertura', 'relatorioglpicomercial'),
                __('Solução', 'relatorioglpicomercial'),
                __('Fechamento', 'relatorioglpicomercial'),
                __('SLA', 'relatorioglpicomercial'),
                __('Horas', 'relatorioglpicomercial'),
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @param array<string, mixed> $data from ReportRenderer::prepareClientData()
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    public static function clientCategories(array $data): array
    {
        $rows = [];
        foreach ($data['categories'] as $category) {
            $rows[] = [
                (string) $category['categoria'],
                (string) $category['chamados'],
                (string) $category['tempo_total_formatado'],
            ];
        }

        return [
            'headers' => [
                __('Categoria', 'relatorioglpicomercial'),
                __('Chamados', 'relatorioglpicomercial'),
                __('Horas', 'relatorioglpicomercial'),
            ],
            'rows'    => $rows,
        ];
    }

    /**
     * Table of the general report, with the columns the user chose (same rule
     * as the PDF: the consumption bar only exists on screen).
     *
     * @param array<string, mixed> $data    from ReportRenderer::prepareGeneralData()
     * @param list<string>         $visible column keys, see GeneralReportColumns::sanitize()
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    public static function generalRows(array $data, array $visible): array
    {
        $catalog    = GeneralReportColumns::getCatalog();
        $exportable = static fn (string $key): bool => $key !== 'barra' && isset($catalog[$key]);
        $keys       = array_values(array_filter($visible, $exportable));
        if ($keys === []) {
            $keys = array_values(array_filter(GeneralReportColumns::getDefaultKeys(), $exportable));
        }
        $has_contrato = in_array('contrato', $keys, true);

        $rows = [];
        foreach ($data['rows'] as $row) {
            $line = [];
            foreach ($keys as $key) {
                $line[] = match ($key) {
                    // Like the screen: without the Contrato column, an entity with
                    // several contracts names the contract next to the client.
                    'cliente' => (string) $row['nome']
                        . (!$has_contrato && ($row['contrato'] ?? '') !== '' ? ' — ' . $row['contrato'] : ''),
                    'consumo' => self::decimal((float) $row['percentual']),
                    default   => (string) ($row[$catalog[$key]['field']] ?? ''),
                };
            }
            $rows[] = $line;
        }

        $total = [];
        foreach ($keys as $key) {
            $total[] = match ($key) {
                'consumo' => self::decimal((float) $data['total_percentual']),
                default   => $catalog[$key]['total'] !== '' ? (string) $data[$catalog[$key]['total']] : '',
            };
        }
        if ($catalog[$keys[0]]['total'] === '') {
            $total[0] = __('Total', 'relatorioglpicomercial');
        }
        $rows[] = $total;

        return [
            'headers' => array_map(
                static fn (string $key): string => $key === 'consumo'
                    ? __('Consumo (%)', 'relatorioglpicomercial')
                    : $catalog[$key]['label'],
                $keys
            ),
            'rows' => $rows,
        ];
    }

    /**
     * Ticket table of the dashboard, with the columns the user chose, in
     * catalog order (the same order as on screen).
     *
     * @param array<string, mixed> $data    from DashboardRenderer::prepareData()
     * @param list<string>         $visible column keys, see DashboardColumns::sanitize()
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    public static function dashboardTickets(array $data, array $visible): array
    {
        $columns = array_values(array_filter(
            DashboardColumns::describe($visible),
            static fn (array $column): bool => $column['visible']
        ));

        $rows = [];
        foreach ($data['rows'] as $row) {
            $line = [];
            foreach ($columns as $column) {
                $line[] = (string) ($row[$column['field']] ?? '');
            }
            $rows[] = $line;
        }

        if ($columns !== []) {
            $total = array_fill(0, count($columns), '');
            foreach ($columns as $index => $column) {
                if ($column['key'] === 'periodo') {
                    $total[$index] = (string) $data['total_periodo_fmt'];
                }
            }
            if ($columns[0]['key'] !== 'periodo') {
                $total[0] = __('Total', 'relatorioglpicomercial');
            }
            $rows[] = $total;
        }

        return [
            'headers' => array_map(static fn (array $column): string => $column['label'], $columns),
            'rows'    => $rows,
        ];
    }

    /**
     * @param array<string, mixed> $data from DashboardRenderer::prepareData()
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    public static function dashboardCategories(array $data): array
    {
        $rows = [];
        foreach ($data['categorias'] as $categoria) {
            $rows[] = [
                (string) $categoria['categoria'],
                (string) $categoria['chamados'],
                (string) $categoria['tempo_fmt'],
            ];
        }
        $rows[] = [
            __('Total', 'relatorioglpicomercial'),
            (string) $data['total_chamados_categorias'],
            (string) $data['total_periodo_fmt'],
        ];

        return [
            'headers' => [
                __('Categoria', 'relatorioglpicomercial'),
                __('Chamados', 'relatorioglpicomercial'),
                __('Total Horas', 'relatorioglpicomercial'),
            ],
            'rows'    => $rows,
        ];
    }

    /**
     * @param list<string>       $headers
     * @param list<list<string>> $rows
     */
    public static function toCsv(array $headers, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new \RuntimeException('Unable to open a temporary stream for the CSV');
        }

        foreach (array_merge([$headers], $rows) as $line) {
            fputcsv($handle, array_map([self::class, 'sanitizeCell'], $line), self::DELIMITER, '"', '', "\r\n");
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF" . $csv;
    }

    /**
     * The table as a download response. GLPI 11 runs the front scripts inside a
     * Symfony controller, so a script hands its response back (`return ...`)
     * instead of writing headers and bytes by itself.
     *
     * @param array{headers: list<string>, rows: list<list<string>>} $table
     */
    public static function stream(string $filename, array $table): Response
    {
        return new Response(self::toCsv($table['headers'], $table['rows']), 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename),
            'Cache-Control'       => 'private, must-revalidate',
        ]);
    }

    /**
     * File name such as "relatorio-comercial-chamados-12_2026-11-01_2026-11-30.csv".
     */
    public static function filename(string $prefix, string $date_start, string $date_end): string
    {
        $prefix = (string) preg_replace('/[^a-z0-9_-]+/i', '-', $prefix);

        return sprintf('%s_%s_%s.csv', $prefix, $date_start, $date_end);
    }

    /**
     * Neutralizes cells a spreadsheet would run as a formula (CSV injection):
     * ticket titles and names are typed by users. A lone "-" (empty date) is
     * left as is, it is not a formula.
     */
    public static function sanitizeCell(string $value): string
    {
        if ($value === '' || $value === '-') {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $value : $value;
    }

    /** 87.5 → "87,5": the decimal separator Excel expects in pt-BR, no thousands separator. */
    private static function decimal(float $number): string
    {
        return number_format($number, 1, ',', '');
    }
}
