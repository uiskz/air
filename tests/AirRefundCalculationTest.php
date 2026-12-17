<?php
declare(strict_types=1);

namespace Uiskz\Air\Tests;

use PHPUnit\Framework\TestCase;
use Uiskz\Air\AirRefundCalculation;
use Uiskz\Air\AirTicketRefund;

final class AirRefundCalculationTest extends TestCase
{
    private function line(string $number, float $total, float $penalty, float $refund, string $currency = 'KZT'): AirTicketRefund
    {
        $line = new AirTicketRefund();
        $line->number = $number;
        $line->currency = $currency;
        $line->totalAmount = $total;
        $line->penaltyAmount = $penalty;
        $line->refundAmount = $refund;

        return $line;
    }

    public function testTotalsAreTheSumsOfTheCalculatedTickets(): void
    {
        $calculation = new AirRefundCalculation();
        $calculation->addTicket($this->line('4651111111111', 42182, 10000, 32182));
        $calculation->addTicket($this->line('4652222222222', 5000, 5000, 0));

        $this->assertSame('KZT', $calculation->currency);
        $this->assertSame(47182.0, $calculation->totalAmount);
        $this->assertSame(15000.0, $calculation->penaltyAmount);
        $this->assertSame(32182.0, $calculation->refundAmount);
        $this->assertTrue($calculation->guaranteed);
        $this->assertFalse($calculation->hasErrors());
    }

    public function testFailedTicketKeepsItsLineButNotItsAmounts(): void
    {
        $failed = $this->line('4652222222222', 5000, 0, 5000);
        $failed->errors[] = 'FORM OF PAYMENT NOT PERMITTED FOR REFUND';

        $calculation = new AirRefundCalculation();
        $calculation->addTicket($this->line('4651111111111', 42182, 10000, 32182));
        $calculation->addTicket($failed);

        $this->assertCount(2, $calculation->tickets);
        $this->assertSame(32182.0, $calculation->refundAmount);
        $this->assertTrue($calculation->hasErrors());
        $this->assertSame(['4652222222222: FORM OF PAYMENT NOT PERMITTED FOR REFUND'], $calculation->allErrors());
    }

    public function testTicketInAnotherCurrencyIsNotMixedIntoTheTotals(): void
    {
        $calculation = new AirRefundCalculation();
        $calculation->addTicket($this->line('4651111111111', 42182, 10000, 32182));
        $calculation->addTicket($this->line('4652222222222', 100, 0, 100, 'USD'));

        $this->assertSame(32182.0, $calculation->refundAmount);
        $this->assertTrue($calculation->tickets[1]->hasErrors());
    }

    public function testNotGuaranteedTicketMakesTheRefundNotGuaranteed(): void
    {
        $line = $this->line('4651111111111', 42182, 10000, 32182);
        $line->guaranteed = false;

        $calculation = new AirRefundCalculation();
        $calculation->addTicket($line);

        $this->assertFalse($calculation->guaranteed);
    }

    public function testErrorOfTheWholeCalculation(): void
    {
        $calculation = new AirRefundCalculation();
        $calculation->addError('Reservation not found');

        $this->assertTrue($calculation->hasErrors());
        $this->assertSame(['Reservation not found'], $calculation->allErrors());
    }

    public function testFindsTheLineOfATicket(): void
    {
        $calculation = new AirRefundCalculation();
        $calculation->addTicket($this->line('4651111111111', 1, 0, 1));

        $this->assertSame('4651111111111', $calculation->findTicket('4651111111111')?->number);
        $this->assertNull($calculation->findTicket('4659999999999'));
    }

    public function testExpiry(): void
    {
        $now = new \DateTimeImmutable('2026-12-15 10:00:00', new \DateTimeZone('UTC'));
        $calculation = new AirRefundCalculation();
        $this->assertFalse($calculation->isExpired($now));

        $calculation->expiresIn(600, $now);

        $this->assertSame('2026-12-15T10:10:00+00:00', $calculation->expiresAt);
        $this->assertFalse($calculation->isExpired($now->modify('+9 minutes')));
        $this->assertTrue($calculation->isExpired($now->modify('+10 minutes')));
    }

    public function testRefundedTickets(): void
    {
        $refunded = $this->line('4651111111111', 1, 0, 1);
        $refunded->refunded = true;
        $calculation = new AirRefundCalculation();
        $calculation->addTicket($refunded);
        $calculation->addTicket($this->line('4652222222222', 1, 0, 1));

        $this->assertSame([$refunded], $calculation->refundedTickets());
    }

    public function testTotalsAreSummedAgainAfterTheConfirmation(): void
    {
        $calculation = new AirRefundCalculation();
        $calculation->addTicket($this->line('4651111111111', 42182, 10000, 32182));
        $calculation->addTicket($this->line('4652222222222', 42182, 10000, 32182));

        $calculation->tickets[0]->refundAmount = 37182;
        $calculation->tickets[0]->penaltyAmount = 5000;
        $calculation->tickets[1]->errors[] = 'Not refunded';
        $calculation->refreshTotals();

        $this->assertCount(2, $calculation->tickets);
        $this->assertSame(37182.0, $calculation->refundAmount);
        $this->assertSame(5000.0, $calculation->penaltyAmount);
        $this->assertSame(42182.0, $calculation->totalAmount);
    }
}
