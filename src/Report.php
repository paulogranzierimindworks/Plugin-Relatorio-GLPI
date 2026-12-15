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

use Contract;
use DateTime;
use Entity;
use Glpi\DBAL\QueryExpression;

/**
 * Builds the data used by the two commercial reports (per-client tickets/SLA
 * and general contracted-vs-worked hours), reading directly from the local
 * GLPI database.
 */
class Report
{
    public const RIGHTNAME = 'plugin_relatorioglpicomercial_report';

    /** Separate right so a profile can see the ticket dashboard without the commercial report. */
    public const DASHBOARD_RIGHTNAME = 'plugin_relatorioglpicomercial_dashboard';

    /** Shown as the contract type of a contract that has none. */
    public const NO_CONTRACT_TYPE = 'Sem tipo';

    /**
     * Validate a "Y-m-d" date string (round-trip check, rejects malformed input).
     */
    public static function isValidDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    public static function entityExists(int $entities_id): bool
    {
        return $entities_id > 0 && Entity::getById($entities_id) !== false;
    }

    /**
     * Tickets of a given entity in the given period, with aggregated worked
     * time, requester and technician.
     *
     * Same criterion as the dashboard ({@see DashboardReport::getRows()}): a
     * ticket belongs to the period when it was opened in it OR has worked time
     * (ticket tasks) inside it. "tempo_trabalhado_segundos" is the time logged
     * inside the period, so a ticket opened in an earlier month only bills the
     * hours worked in this one.
     *
     * @return array<int, array{
     *     id: int,
     *     titulo: string,
     *     tipo: string,
     *     situacao: string,
     *     categoria: string,
     *     requerente: string,
     *     tecnico: string,
     *     data_abertura: ?string,
     *     data_solucao: ?string,
     *     data_fechamento: ?string,
     *     tempo_trabalhado_segundos: int,
     * }>
     */
    public static function getTicketsForEntity(int $entities_id, string $date_start, string $date_end): array
    {
        global $DB;

        $start = $DB::quoteValue($date_start . ' 00:00:00');
        $end   = $DB::quoteValue($date_end . ' 23:59:59');

        // 1. Worked time per ticket inside the period (tasks of this entity's tickets).
        $worked = [];
        $tasks = $DB->request([
            'SELECT'     => [
                'glpi_tickettasks.tickets_id',
                new QueryExpression('SUM(glpi_tickettasks.actiontime)', 'segundos'),
            ],
            'FROM'       => 'glpi_tickettasks',
            'INNER JOIN' => [
                'glpi_tickets' => ['ON' => ['glpi_tickettasks' => 'tickets_id', 'glpi_tickets' => 'id']],
            ],
            'WHERE'      => [
                'glpi_tickets.is_deleted'  => 0,
                'glpi_tickets.entities_id' => $entities_id,
                new QueryExpression('glpi_tickettasks.date >= ' . $start),
                new QueryExpression('glpi_tickettasks.date <= ' . $end),
            ],
            'GROUPBY'    => 'glpi_tickettasks.tickets_id',
        ]);
        foreach ($tasks as $task) {
            $worked[(int) $task['tickets_id']] = (int) $task['segundos'];
        }

        // 2. Tickets opened in the period or worked in it.
        $period_sql = 'glpi_tickets.date >= ' . $start . ' AND glpi_tickets.date <= ' . $end;
        if (!empty($worked)) {
            $period_sql = '(' . $period_sql . ') OR glpi_tickets.id IN ('
                . implode(',', array_map('intval', array_keys($worked))) . ')';
        }

        $iterator = $DB->request([
            'SELECT'     => [
                'glpi_tickets.id',
                'glpi_tickets.name AS titulo',
                'glpi_tickets.type',
                'glpi_tickets.date AS data_abertura',
                'glpi_tickets.time_to_resolve',
                'glpi_tickets.solvedate AS data_solucao',
                'glpi_tickets.closedate AS data_fechamento',
                'glpi_itilcategories.completename AS categoria',
            ],
            'FROM'       => 'glpi_tickets',
            'LEFT JOIN'  => [
                'glpi_itilcategories' => [
                    'ON' => ['glpi_tickets' => 'itilcategories_id', 'glpi_itilcategories' => 'id'],
                ],
            ],
            'WHERE'      => [
                'glpi_tickets.is_deleted'  => 0,
                'glpi_tickets.entities_id' => $entities_id,
                new QueryExpression('(' . $period_sql . ')'),
            ],
            'ORDER'      => 'glpi_tickets.date ASC',
        ]);

        $tickets = [];
        $ticket_ids = [];
        foreach ($iterator as $row) {
            $ticket_ids[] = (int) $row['id'];
            $tickets[(int) $row['id']] = [
                'id'                        => (int) $row['id'],
                'titulo'                    => (string) $row['titulo'],
                'tipo'                      => ((int) $row['type']) === 2 ? 'Requisição' : 'Incidente',
                'situacao'                  => ($row['data_solucao'] !== null && $row['time_to_resolve'] !== null && $row['data_solucao'] > $row['time_to_resolve'])
                    ? 'Violação'
                    : 'Normal',
                'categoria'                 => $row['categoria'] !== null ? (string) $row['categoria'] : 'Sem categoria',
                'requerente'                => '-',
                'tecnico'                   => '-',
                'data_abertura'             => $row['data_abertura'],
                'data_solucao'              => $row['data_solucao'],
                'data_fechamento'           => $row['data_fechamento'],
                'tempo_trabalhado_segundos' => $worked[(int) $row['id']] ?? 0,
            ];
        }

        if (empty($ticket_ids)) {
            return [];
        }

        // Single batched query for requester (type=1) and technician (type=2),
        // instead of two correlated LIMIT-1 subqueries per row.
        $actors = $DB->request([
            'SELECT'     => [
                'glpi_tickets_users.tickets_id',
                'glpi_tickets_users.type',
                new QueryExpression("CONCAT(glpi_users.firstname, ' ', glpi_users.realname)", 'nome'),
            ],
            'FROM'       => 'glpi_tickets_users',
            'INNER JOIN' => [
                'glpi_users' => ['ON' => ['glpi_tickets_users' => 'users_id', 'glpi_users' => 'id']],
            ],
            'WHERE'      => [
                'glpi_tickets_users.tickets_id' => $ticket_ids,
                'glpi_tickets_users.type'       => [1, 2],
            ],
        ]);

        foreach ($actors as $actor) {
            $tickets_id = (int) $actor['tickets_id'];
            if (!isset($tickets[$tickets_id])) {
                continue;
            }
            if ((int) $actor['type'] === 1 && $tickets[$tickets_id]['requerente'] === '-') {
                $tickets[$tickets_id]['requerente'] = (string) $actor['nome'];
            } elseif ((int) $actor['type'] === 2 && $tickets[$tickets_id]['tecnico'] === '-') {
                $tickets[$tickets_id]['tecnico'] = (string) $actor['nome'];
            }
        }

        return array_values($tickets);
    }

    /**
     * Aggregates worked time by category from an already-fetched ticket list
     * (no extra query — mirrors what was a second SQL query in the original
     * n8n flow).
     *
     * @param array<int, array{categoria: string, tempo_trabalhado_segundos: int}> $tickets
     * @return array<int, array{categoria: string, tempo_total_segundos: int, chamados: int}>
     */
    public static function getHoursByCategory(array $tickets): array
    {
        $byCategory = [];
        $countByCategory = [];
        foreach ($tickets as $ticket) {
            $categoria = $ticket['categoria'];
            $byCategory[$categoria] = ($byCategory[$categoria] ?? 0) + $ticket['tempo_trabalhado_segundos'];
            $countByCategory[$categoria] = ($countByCategory[$categoria] ?? 0) + 1;
        }

        $result = [];
        foreach ($byCategory as $categoria => $segundos) {
            $result[] = [
                'categoria'            => (string) $categoria,
                'tempo_total_segundos' => $segundos,
                'chamados'             => $countByCategory[$categoria],
            ];
        }

        return $result;
    }

    /**
     * The entities the general report covers: those with at least one contract
     * (including contracts with 0 hours), excluding the "INATIVOS" branch.
     *
     * Shared by getGeneralReport() and by the scheduled-email configuration
     * page, which lists exactly the same clients.
     *
     * By default the contracted hours of all contracts of an entity are summed
     * into a single row. With $per_contract, each contract gets its own row
     * (an entity with 2 contracts appears twice); "contrato" then carries the
     * contract name when the entity has more than one, '' otherwise, and
     * "contrato_nome" always carries it (the optional "Contrato" column).
     *
     * Deleted contracts (trash) and contract templates are not counted, unless
     * $include_deleted / $include_templates ask for them (the "Horas por
     * Cliente" filters). With a period ($date_start/$date_end, "Y-m-d"), only
     * the contracts in force during it are counted too (see
     * isContractInForce()); without one (client lists of the configuration
     * pages) every contract counts.
     *
     * Each row also carries "tipo_contrato", the contract type
     * (glpi_contracttypes: banco de horas, suporte, projeto...) or "Sem tipo";
     * an entity whose summed contracts have several types lists them all. With
     * $contracttypes_id, only the contracts of that type are counted.
     *
     * A deleted or template contract always names itself in "contrato" (even
     * when it is the entity's only one), with a "(na lixeira)" / "(modelo)"
     * mark, so it never passes for a live contract on screen, PDF or CSV.
     *
     * @return array<int, array{entities_id: int, nome: string, horas_contratadas: float, tipo_contrato: string, contrato?: string, contrato_nome?: string}>
     */
    public static function getEntitiesWithContract(
        bool $per_contract = false,
        ?string $date_start = null,
        ?string $date_end = null,
        bool $include_deleted = false,
        bool $include_templates = false,
        int $contracttypes_id = 0
    ): array {
        global $DB;

        $type_names = self::getContractTypeNames();

        $names = [];
        foreach (
            $DB->request([
                'SELECT' => ['id', 'completename'],
                'FROM'   => 'glpi_entities',
                'WHERE'  => ['completename' => ['NOT LIKE', '%INATIVOS%']],
            ]) as $entity
        ) {
            $names[(int) $entity['id']] = $entity['completename'];
        }

        $where = [];
        if (!$include_deleted) {
            $where['is_deleted'] = 0;
        }
        if (!$include_templates) {
            $where['is_template'] = 0;
        }
        if ($contracttypes_id > 0) {
            $where['contracttypes_id'] = $contracttypes_id;
        }

        // One entry per contract: [entities_id, contract name, contracted hours, deleted/template, contract type].
        $contracts = [];
        foreach (
            $DB->request([
                'SELECT' => [
                    'id', 'entities_id', 'name', 'template_name', 'num', 'is_deleted', 'is_template', 'contracttypes_id',
                    'begin_date', 'duration', 'renewal', 'periodicity',
                ],
                'FROM'   => 'glpi_contracts',
                'WHERE'  => $where,
                'ORDER'  => 'id',
            ]) as $contract
        ) {
            if (
                $date_start !== null
                && $date_end !== null
                && !self::isContractInForce(
                    $contract['begin_date'] !== null ? (string) $contract['begin_date'] : null,
                    (int) $contract['duration'],
                    (int) $contract['renewal'],
                    (int) $contract['periodicity'],
                    $date_start,
                    $date_end
                )
            ) {
                continue;
            }
            $contract_name = trim((string) $contract['name']);
            $flagged       = false;
            if ((int) $contract['is_template'] === 1) {
                if ($contract_name === '') {
                    $contract_name = trim((string) $contract['template_name']);
                }
                $contract_name = trim($contract_name . ' (modelo)');
                $flagged       = true;
            }
            if ((int) $contract['is_deleted'] === 1) {
                $contract_name = trim($contract_name . ' (na lixeira)');
                $flagged       = true;
            }

            $contracts[] = [
                (int) $contract['entities_id'],
                $contract_name,
                (float) $contract['num'],
                $flagged,
                $type_names[(int) $contract['contracttypes_id']] ?? self::NO_CONTRACT_TYPE,
            ];
        }

        if (!$per_contract) {
            $summed = [];
            $types  = [];
            foreach ($contracts as [$entities_id, , $num, , $type]) {
                $summed[$entities_id] = ($summed[$entities_id] ?? 0) + $num;
                $types[$entities_id][$type] = true;
            }
            $contracts = [];
            foreach ($summed as $entities_id => $num) {
                $contracts[] = [$entities_id, '', $num, false, implode(', ', array_keys($types[$entities_id]))];
            }
        }

        $per_entity = array_count_values(array_column($contracts, 0));

        $result = [];
        foreach ($contracts as [$entities_id, $contract_name, $horas_contratadas, $flagged, $type]) {
            // Contracts with 0 hours are kept: active clients without a
            // contracted-hours allowance must still show up in the report.
            if ($horas_contratadas < 0 || !isset($names[$entities_id])) {
                continue;
            }
            $segments = explode('>', $names[$entities_id]);
            $row = [
                'entities_id'       => $entities_id,
                'nome'              => trim(end($segments)),
                'horas_contratadas' => $horas_contratadas,
                'tipo_contrato'     => (string) $type,
            ];
            if ($per_contract) {
                $row['contrato']      = ($per_entity[$entities_id] > 1 || $flagged) ? $contract_name : '';
                $row['contrato_nome'] = $contract_name;
            }
            $result[] = $row;
        }

        // Stable sort (PHP 8+): contracts of one entity keep their id order.
        usort($result, static fn (array $a, array $b): int => $a['entities_id'] <=> $b['entities_id']);

        return $result;
    }

    /**
     * Contract types (glpi_contracttypes) by id.
     *
     * @return array<int, string>
     */
    public static function getContractTypeNames(): array
    {
        global $DB;

        $names = [];
        foreach ($DB->request(['SELECT' => ['id', 'name'], 'FROM' => 'glpi_contracttypes', 'ORDER' => 'name']) as $type) {
            $names[(int) $type['id']] = (string) $type['name'];
        }

        return $names;
    }

    /**
     * Whether a contract is in force at some point of the [$date_start,
     * $date_end] period (inclusive, "Y-m-d").
     *
     * The end date follows the one GLPI shows for the contract: start date +
     * duration in months (+ periodicity for an express renewal), the contract
     * covering up to the day before. A contract never expires when it has no
     * duration or renews tacitly; one without a start date has no validity
     * set in GLPI and is treated as in force.
     */
    public static function isContractInForce(
        ?string $begin_date,
        int $duration,
        int $renewal,
        int $periodicity,
        string $date_start,
        string $date_end
    ): bool {
        if ($begin_date === null || $begin_date === '') {
            return true;
        }

        $begin = substr($begin_date, 0, 10);
        if ($begin > $date_end) {
            return false;
        }

        if ($duration <= 0 || $renewal === Contract::RENEWAL_TACIT) {
            return true;
        }

        $months = $duration + ($renewal === Contract::RENEWAL_EXPRESS ? max($periodicity, 0) : 0);
        $last_day = (new DateTime($begin))
            ->modify('+' . $months . ' month')
            ->modify('-1 day')
            ->format('Y-m-d');

        return $last_day >= $date_start;
    }

    /**
     * All entities outside the "INATIVOS" branch, regardless of contract —
     * unlike getEntitiesWithContract(), the ticket dashboard has no concept of
     * contracted hours.
     *
     * @return array<int, array{entities_id: int, nome: string}>
     */
    public static function getAllSelectableEntities(): array
    {
        global $DB;

        $result = [];
        foreach (
            $DB->request([
                'SELECT' => ['id', 'completename'],
                'FROM'   => 'glpi_entities',
                'WHERE'  => ['completename' => ['NOT LIKE', '%INATIVOS%']],
            ]) as $entity
        ) {
            $segments = explode('>', $entity['completename']);
            $result[] = [
                'entities_id' => (int) $entity['id'],
                'nome'        => trim(end($segments)),
            ];
        }

        usort($result, static fn (array $a, array $b): int => $a['entities_id'] <=> $b['entities_id']);

        return $result;
    }

    /**
     * The entities selectable for a given report type: entities with a
     * contract for the commercial report (same list it has always used), all
     * non-inactive entities for the ticket dashboard.
     *
     * @return array<int, array{entities_id: int, nome: string}>
     */
    public static function getSelectableEntities(string $report_type): array
    {
        if ($report_type === TransmissionGroup::REPORT_DASHBOARD) {
            return self::getAllSelectableEntities();
        }

        return array_map(
            static fn (array $entity): array => ['entities_id' => $entity['entities_id'], 'nome' => $entity['nome']],
            self::getEntitiesWithContract()
        );
    }

    /**
     * Entities with a contract in force in the given period, contracted vs.
     * worked hours in it, and the resulting percentage. Expired contracts are
     * not counted; deleted and template ones only with $include_deleted /
     * $include_templates (filters of the "Horas por Cliente" screen — the
     * scheduled e-mails never use them).
     *
     * Worked hours follow the same criterion as getTicketsForEntity(): the time
     * of the tasks dated inside the period, whenever their ticket was opened, so
     * the totals match the ticket tables.
     *
     * With $only_with_tickets, entities without any ticket opened or worked in
     * the period are left out (the on-screen/PDF general report); their contracted hours
     * then do not count in the totals either. The scheduled e-mails keep the
     * default (false), so every client with a contract still gets its summary.
     *
     * With $per_contract, one row per contract instead of one per entity: a
     * client with 2 contracts appears twice, each row carrying the entity's
     * full worked hours (tickets are not tied to a contract).
     *
     * With $contracttypes_id, only the contracts of that type are counted (a
     * client without one is left out).
     *
     * @return array<int, array{
     *     entities_id: int,
     *     nome: string,
     *     tipo_contrato: string,
     *     contrato?: string,
     *     contrato_nome?: string,
     *     horas_contratadas: float,
     *     horas_trabalhadas: float,
     *     percentual: float,
     * }>
     */
    public static function getGeneralReport(
        string $date_start,
        string $date_end,
        bool $only_with_tickets = false,
        bool $per_contract = false,
        bool $include_deleted = false,
        bool $include_templates = false,
        int $contracttypes_id = 0
    ): array {
        global $DB;

        $start = $DB::quoteValue($date_start . ' 00:00:00');
        $end   = $DB::quoteValue($date_end . ' 23:59:59');

        // Hours per entity, only for the entities that have tickets in the period.
        $worked = [];

        // 1. Worked time inside the period, by task date (whenever the ticket was opened).
        $workedIterator = $DB->request([
            'SELECT'     => [
                'glpi_tickets.entities_id',
                new QueryExpression('SUM(glpi_tickettasks.actiontime) / 3600', 'horas_trabalhadas'),
            ],
            'FROM'       => 'glpi_tickettasks',
            'INNER JOIN' => [
                'glpi_tickets' => ['ON' => ['glpi_tickettasks' => 'tickets_id', 'glpi_tickets' => 'id']],
            ],
            'WHERE'      => [
                'glpi_tickets.is_deleted' => 0,
                new QueryExpression('glpi_tickettasks.date >= ' . $start),
                new QueryExpression('glpi_tickettasks.date <= ' . $end),
            ],
            'GROUPBY'    => 'glpi_tickets.entities_id',
        ]);
        foreach ($workedIterator as $row) {
            $worked[(int) $row['entities_id']] = (float) $row['horas_trabalhadas'];
        }

        // 2. Entities with tickets opened in the period but no time logged in it.
        $openedIterator = $DB->request([
            'SELECT'  => ['entities_id'],
            'FROM'    => 'glpi_tickets',
            'WHERE'   => [
                'is_deleted' => 0,
                new QueryExpression('glpi_tickets.date >= ' . $start),
                new QueryExpression('glpi_tickets.date <= ' . $end),
            ],
            'GROUPBY' => 'entities_id',
        ]);
        foreach ($openedIterator as $row) {
            $worked[(int) $row['entities_id']] ??= 0.0;
        }

        $result = [];
        foreach (self::getEntitiesWithContract($per_contract, $date_start, $date_end, $include_deleted, $include_templates, $contracttypes_id) as $entity) {
            if ($only_with_tickets && !isset($worked[$entity['entities_id']])) {
                continue;
            }
            $horas_trabalhadas = $worked[$entity['entities_id']] ?? 0.0;
            // No contracted hours: any worked time counts as full (100%) usage.
            if ($entity['horas_contratadas'] > 0) {
                $percentual = ($horas_trabalhadas / $entity['horas_contratadas']) * 100;
            } else {
                $percentual = $horas_trabalhadas > 0 ? 100.0 : 0.0;
            }
            $result[] = $entity + [
                'horas_trabalhadas' => $horas_trabalhadas,
                'percentual'        => $percentual,
            ];
        }

        return $result;
    }
}
