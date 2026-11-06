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

use Auth;
use Contract;
use DateInterval;
use DateTime;
use Entity;
use Glpi\Console\AbstractCommand;
use ITILCategory;
use Session;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Ticket;
use TicketTask;
use User;

/**
 * Creates a client (entity) whose contract has number (contracted hours) = 0,
 * plus 3 closed tickets in a past month (October by default).
 *
 * Independent from seed_demo_data: it does not change it. Everything created
 * uses the "[Seed] " prefix, so "seed_demo_data --reset" also removes it.
 *
 * Usage:
 *   php bin/console plugins:relatorioglpicomercial:seed_zero_contract
 *   php bin/console plugins:relatorioglpicomercial:seed_zero_contract --month=2026-10
 */
class SeedZeroContractCommand extends AbstractCommand
{
    private const SEED_PREFIX = '[Seed] ';
    private const ENTITY_NAME = 'Cliente Contrato Zero';

    protected function configure()
    {
        $this->setName('plugins:relatorioglpicomercial:seed_zero_contract');
        $this->setDescription(
            'Cria uma entidade com contrato de número 0 e 3 chamados finalizados em outubro'
        );
        $this->addOption(
            'month',
            'm',
            InputOption::VALUE_REQUIRED,
            'Mês dos chamados, no formato AAAA-MM (padrão: último outubro já iniciado)',
            $this->defaultMonth()
        );
        $this->addOption(
            'username',
            'u',
            InputOption::VALUE_REQUIRED,
            'Usuário GLPI usado para criar os dados (precisa de direitos de super-admin)',
            'glpi'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $month = (string) $input->getOption('month');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw new InvalidArgumentException('A opção --month deve estar no formato AAAA-MM (ex.: 2026-10).');
        }
        $month_start = new DateTime($month . '-01 00:00:00');
        $now         = new DateTime('now');
        if ($month_start > $now) {
            throw new InvalidArgumentException('A opção --month não pode ser um mês futuro.');
        }
        $month_end = (clone $month_start)->modify('last day of this month')->setTime(23, 59, 59);

        $this->loadUserSession($input->getOption('username'));

        $entities_id = $this->getOrCreateEntity(self::ENTITY_NAME);
        $this->getOrCreateZeroContract($entities_id, $month_start);

        if ($this->hasSeedTickets($entities_id, $month)) {
            $output->writeln(sprintf(
                '<comment>"%s" já possui chamados de exemplo em %s, nada a criar.</comment>',
                self::SEED_PREFIX . self::ENTITY_NAME,
                $month
            ));
            return 0;
        }

        $category_id = $this->getOrCreateCategory('Suporte Técnico');
        $actors      = $this->getActorPool();

        // [opening day of month, ticket type, task hours]
        $plan = [
            [3,  Ticket::INCIDENT_TYPE, [2]],
            [10, Ticket::DEMAND_TYPE,   [1, 1]],
            [18, Ticket::INCIDENT_TYPE, [3]],
        ];

        $created = 0;
        foreach ($plan as $index => [$day, $type, $hours]) {
            $open = (clone $month_start)->setDate(
                (int) $month_start->format('Y'),
                (int) $month_start->format('n'),
                $day
            )->setTime(9 + $index, 15);
            $open = min($open, $month_end);

            $requester  = $actors[$index % count($actors)];
            $technician = $actors[($index + 1) % count($actors)];

            $tickets_id = (new Ticket())->add([
                'name'                => self::SEED_PREFIX . self::ENTITY_NAME . ' - ' . $month . ' - Chamado ' . ($index + 1),
                'content'             => 'Chamado de exemplo gerado por plugins:relatorioglpicomercial:seed_zero_contract.',
                'entities_id'         => $entities_id,
                'type'                => $type,
                'itilcategories_id'   => $category_id,
                'date'                => $open->format('Y-m-d H:i:s'),
                '_users_id_requester' => $requester,
                '_users_id_assign'    => $technician,
                '_skip_auto_assign'   => true,
            ]);
            if (!$tickets_id) {
                continue;
            }
            $created++;

            foreach ($hours as $task_index => $task_hours) {
                (new TicketTask())->add([
                    'tickets_id'    => $tickets_id,
                    'content'       => 'Atendimento técnico registrado para testes.',
                    'actiontime'    => (int) ($task_hours * HOUR_TIMESTAMP),
                    'users_id'      => $technician,
                    'users_id_tech' => $technician,
                    'state'         => \Planning::DONE,
                    'begin'         => (clone $open)->add(new DateInterval('PT' . ($task_index + 1) . 'H'))->format('Y-m-d H:i:s'),
                ]);
            }

            $this->closeTicket((int) $tickets_id, $open);
        }

        $output->writeln(sprintf(
            '<info>Concluído: entidade "%s" com contrato 0 e %d chamado(s) finalizado(s) em %s.</info>',
            self::SEED_PREFIX . self::ENTITY_NAME,
            $created,
            $month
        ));

        return 0;
    }

    /** October of the current year, or of the previous one if it has not started yet. */
    private function defaultMonth(): string
    {
        $year = (int) date('Y');
        if ((int) date('n') < 10) {
            $year--;
        }

        return sprintf('%04d-10', $year);
    }

    /**
     * Same approach as SeedDemoDataCommand::loadUserSession (GLPI 10 has no core helper).
     */
    private function loadUserSession(string $username): void
    {
        $user = new User();
        if (!$user->getFromDBbyName($username)) {
            throw new InvalidArgumentException(
                __('User name defined by --username option is invalid.')
            );
        }

        $lang             = $_SESSION['glpilanguage'];
        $session_use_mode = $_SESSION['glpi_use_mode'];

        $auth = new Auth();
        $auth->auth_succeded = true;
        $auth->user = $user;
        Session::init($auth);

        $_SESSION['glpilanguage']  = $lang;
        $_SESSION['glpi_use_mode'] = $session_use_mode;
        Session::loadLanguage();
    }

    private function getOrCreateEntity(string $name): int
    {
        $full_name = self::SEED_PREFIX . $name;

        $entity = new Entity();
        if ($entity->getFromDBByCrit(['name' => $full_name, 'entities_id' => 0])) {
            return (int) $entity->getID();
        }

        $entities_id = $entity->add(['entities_id' => 0, 'name' => $full_name]);
        if (!$entities_id) {
            throw new \RuntimeException("Falha ao criar a entidade \"{$full_name}\".");
        }

        // Refresh the session's active entities so the new entity is usable right away.
        Session::changeActiveEntities('all', true);

        return (int) $entities_id;
    }

    private function getOrCreateZeroContract(int $entities_id, DateTime $begin): void
    {
        global $DB;

        $existing = $DB->request([
            'SELECT' => 'id',
            'FROM'   => Contract::getTable(),
            'WHERE'  => ['entities_id' => $entities_id],
        ]);
        if (count($existing) > 0) {
            return;
        }

        $contract_id = (new Contract())->add([
            'entities_id' => $entities_id,
            'name'        => self::SEED_PREFIX . 'Contrato ' . self::ENTITY_NAME,
            'num'         => '0',
            'begin_date'  => $begin->format('Y-m-d'),
            'duration'    => 12,
        ]);
        if (!$contract_id) {
            throw new \RuntimeException('Falha ao criar o contrato com número 0.');
        }
    }

    private function getOrCreateCategory(string $name): int
    {
        $full_name = self::SEED_PREFIX . $name;

        $category = new ITILCategory();
        if ($category->getFromDBByCrit(['name' => $full_name])) {
            return (int) $category->getID();
        }

        $categories_id = $category->add([
            'entities_id'  => 0,
            'is_recursive' => 1,
            'name'         => $full_name,
        ]);
        if (!$categories_id) {
            throw new \RuntimeException("Falha ao criar a categoria \"{$full_name}\".");
        }

        return (int) $categories_id;
    }

    /**
     * @return int[] Up to 4 distinct, active user ids usable as requester/technician.
     */
    private function getActorPool(): array
    {
        global $DB;

        $ids = [];
        foreach ($DB->request([
            'SELECT' => 'id',
            'FROM'   => 'glpi_users',
            'WHERE'  => ['is_active' => 1, 'is_deleted' => 0],
            'ORDER'  => 'id ASC',
            'LIMIT'  => 4,
        ]) as $row) {
            $ids[] = (int) $row['id'];
        }

        return $ids ?: [(int) Session::getLoginUserID()];
    }

    private function hasSeedTickets(int $entities_id, string $month): bool
    {
        global $DB;

        $rows = $DB->request([
            'SELECT' => 'id',
            'FROM'   => 'glpi_tickets',
            'WHERE'  => ['entities_id' => $entities_id, 'name' => ['LIKE', self::SEED_PREFIX . '% - ' . $month . ' - %']],
        ]);

        return count($rows) > 0;
    }

    /**
     * Ticket::add()/TicketTask::add() rewrite the status once a technician or a
     * done task exists, so the final CLOSED status and the historical dates are
     * applied directly after all side effects (same reason as in seed_demo_data).
     */
    private function closeTicket(int $tickets_id, DateTime $open): void
    {
        global $DB;

        $date      = $open->format('Y-m-d H:i:s');
        $solvedate = (clone $open)->add(new DateInterval('P1D'))->format('Y-m-d H:i:s');
        $closedate = (clone $open)->add(new DateInterval('P2D'))->format('Y-m-d H:i:s');

        $DB->update('glpi_tickets', [
            'status'              => Ticket::CLOSED,
            'date'                => $date,
            'date_creation'       => $date,
            'date_mod'            => $closedate,
            'takeintoaccountdate' => (clone $open)->add(new DateInterval('PT1H'))->format('Y-m-d H:i:s'),
            'solvedate'           => $solvedate,
            'closedate'           => $closedate,
        ], ['id' => $tickets_id]);
    }
}
