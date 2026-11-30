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

use Contract;
use GlpiPlugin\Relatorioglpicomercial\Report;
use PHPUnit\Framework\TestCase;

final class ContractInForceTest extends TestCase
{
    private const START = '2026-11-01';
    private const END   = '2026-11-30';

    private static function inForce(?string $begin, int $duration, int $renewal = Contract::RENEWAL_NEVER, int $periodicity = 0): bool
    {
        return Report::isContractInForce($begin, $duration, $renewal, $periodicity, self::START, self::END);
    }

    public function testContractCoveringThePeriodIsInForce(): void
    {
        $this->assertTrue(self::inForce('2026-01-01', 12));
    }

    public function testContractStartingInsideThePeriodIsInForce(): void
    {
        $this->assertTrue(self::inForce('2026-11-30', 12));
    }

    public function testContractStartingAfterThePeriodIsNotInForce(): void
    {
        $this->assertFalse(self::inForce('2026-12-01', 12));
    }

    public function testContractEndingOnTheFirstDayOfThePeriodIsInForce(): void
    {
        // 2025-11-02 + 12 months - 1 day = 2026-11-01.
        $this->assertTrue(self::inForce('2025-11-02', 12));
    }

    public function testContractExpiredBeforeThePeriodIsNotInForce(): void
    {
        // 2025-11-01 + 12 months - 1 day = 2026-10-31.
        $this->assertFalse(self::inForce('2025-11-01', 12));
    }

    public function testTacitRenewalNeverExpires(): void
    {
        $this->assertTrue(self::inForce('2020-01-01', 12, Contract::RENEWAL_TACIT));
    }

    public function testExpressRenewalAddsThePeriodicity(): void
    {
        $this->assertFalse(self::inForce('2025-11-01', 12, Contract::RENEWAL_EXPRESS, 0));
        $this->assertTrue(self::inForce('2025-11-01', 12, Contract::RENEWAL_EXPRESS, 1));
    }

    public function testNoDurationOrNoStartDateIsInForce(): void
    {
        $this->assertTrue(self::inForce('2020-01-01', 0));
        $this->assertTrue(self::inForce(null, 12));
    }
}
