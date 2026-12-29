<?php
declare(strict_types=1);

namespace Uiskz\Air\Tests;

use PHPUnit\Framework\TestCase;
use Uiskz\Air\AirExchangeEligibility;
use Uiskz\Air\AirTicketExchange;

final class AirExchangeEligibilityTest extends TestCase
{
    private function ticket(string $number, bool $dates = false, bool $route = false, array $errors = []): AirTicketExchange
    {
        $ticket = new AirTicketExchange();
        $ticket->number = $number;
        $ticket->canChangeDates = $dates;
        $ticket->canChangeRoute = $route;
        $ticket->errors = $errors;

        return $ticket;
    }

    public function testEveryTicketMustBeChangeable(): void
    {
        $eligibility = new AirExchangeEligibility();
        self::assertFalse($eligibility->isAllowed());
        self::assertFalse($eligibility->isPartlyAllowed());

        $eligibility->tickets = [$this->ticket('1', route: true), $this->ticket('2', dates: true)];
        self::assertTrue($eligibility->isAllowed());
        self::assertFalse($eligibility->isPartlyAllowed());

        $eligibility->tickets = [$this->ticket('1'), $this->ticket('2', dates: true)];
        self::assertFalse($eligibility->isAllowed());
        self::assertTrue($eligibility->isPartlyAllowed());

        $eligibility->tickets = [$this->ticket('1'), $this->ticket('2')];
        self::assertFalse($eligibility->isPartlyAllowed());
    }

    public function testRefusedTicketIsNotExchanged(): void
    {
        $eligibility = new AirExchangeEligibility();
        $eligibility->tickets = [$this->ticket('1', dates: true, errors: ['Not eligible'])];

        self::assertFalse($eligibility->isAllowed());
    }

    public function testFailedCheckAllowsNothing(): void
    {
        $eligibility = new AirExchangeEligibility();
        $eligibility->tickets = [$this->ticket('1', dates: true)];
        $eligibility->addError('No answer');

        self::assertFalse($eligibility->isAllowed());
    }

    public function testTicketIsFoundByItsNumber(): void
    {
        $eligibility = new AirExchangeEligibility();
        $eligibility->tickets = [$this->ticket('1'), $this->ticket('2')];

        self::assertSame($eligibility->tickets[1], $eligibility->findTicket('2'));
        self::assertNull($eligibility->findTicket('3'));
    }
}
