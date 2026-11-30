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

/**
 * Columns of the "Geral (horas x contrato)" table and which of them each user
 * chose to see (see ColumnPreferences for how the choice is stored). Only the
 * data the report already reads (Report::getGeneralReport()) is offered.
 */
class GeneralReportColumns extends ColumnPreferences
{
    public const CONTEXT = 'plugin:relatorioglpicomercial:general';

    public const GROUP_CLIENT = 'client';
    public const GROUP_HOURS  = 'hours';

    /**
     * Catalog, in display order. "field" is the key of the prepared row holding
     * the text to show and "sort" the one holding its sort value (see
     * ReportRenderer::prepareGeneralData()); "sort_type" is text, num or ''
     * (not sortable); "total" names the prepared total shown in the footer.
     *
     * @return array<string, array{label: string, group: string, field: string, sort: string, sort_type: string, total: string, class: string, default: bool, source: string}>
     */
    public static function getCatalog(): array
    {
        $def = static fn (string $label, string $group, string $field, string $sort, string $sort_type, string $total, string $class, bool $default, string $source): array => [
            'label'     => $label,
            'group'     => $group,
            'field'     => $field,
            'sort'      => $sort,
            'sort_type' => $sort_type,
            'total'     => $total,
            'class'     => $class,
            'default'   => $default,
            'source'    => $source,
        ];

        return [
            'cliente'     => $def(__('Cliente', 'relatorioglpicomercial'), self::GROUP_CLIENT, 'nome', 'nome_sort', 'text', '', '', true, 'glpi_entities.completename (último nível)'),
            'contrato'    => $def(__('Contrato', 'relatorioglpicomercial'), self::GROUP_CLIENT, 'contrato_nome', 'contrato_sort', 'text', '', '', false, 'glpi_contracts.name'),
            'tipo'        => $def(__('Tipo do contrato', 'relatorioglpicomercial'), self::GROUP_CLIENT, 'tipo_contrato', 'tipo_contrato_sort', 'text', '', '', false, 'glpi_contracttypes.name (banco de horas, suporte, projeto...)'),
            'contratadas' => $def(__('Contratadas', 'relatorioglpicomercial'), self::GROUP_HOURS, 'horas_contratadas_fmt', 'horas_contratadas', 'num', 'total_contratadas_fmt', 'text-end text-nowrap', true, 'glpi_contracts.num'),
            'trabalhadas' => $def(__('Trabalhadas', 'relatorioglpicomercial'), self::GROUP_HOURS, 'horas_trabalhadas_fmt', 'horas_trabalhadas', 'num', 'total_trabalhadas_fmt', 'text-end text-nowrap', true, 'SUM(glpi_tickettasks.actiontime) no período'),
            'consumo'     => $def(__('Consumo', 'relatorioglpicomercial'), self::GROUP_HOURS, 'percentual_fmt', 'percentual', 'num', 'total_percentual_fmt', 'text-end text-nowrap fw-bold', true, 'calculado: trabalhadas / contratadas'),
            'barra'       => $def(__('Barra de consumo', 'relatorioglpicomercial'), self::GROUP_HOURS, 'percentual_fmt', 'percentual', '', '', '', true, 'calculado: trabalhadas / contratadas'),
        ];
    }

    /**
     * @return array<string, string> group key => label
     */
    public static function getGroups(): array
    {
        return [
            self::GROUP_CLIENT => __('Cliente e contrato', 'relatorioglpicomercial'),
            self::GROUP_HOURS  => __('Horas', 'relatorioglpicomercial'),
        ];
    }
}
