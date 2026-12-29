<?php
declare(strict_types=1);

namespace Uiskz\Air\Tests;

use PHPUnit\Framework\TestCase;
use Uiskz\Air\AirExchangeAmounts;
use Uiskz\Air\AirExchangeCalculation;
use Uiskz\Air\AirTicketReissue;
use Uiskz\Currency\ConverterInterface;

final class AirExchangeCalculationTest extends TestCase
{
    private function line(string $number, float $total, string $currency = 'INR'): AirTicketReissue
    {
        $line = new AirTicketReissue($number);
        $line->amounts = AirExchangeAmounts::ofTotal($currency, $total, -1164, 8665);

        return $line;
    }

    public function testAmountsAddUpToTheTotal(): void
    {
        $calculation = new AirExchangeCalculation('ABC123');
        $calculation->addTicket($this->line('1', 7501));
        $calculation->addTicket($this->line('2', 9501));

        self::assertSame(17002.0, $calculation->amounts->total);
        self::assertSame(-2328.0, $calculation->amounts->taxDifference);
        self::assertSame(17330.0, $calculation->amounts->penalty);
        self::assertSame(2000.0, $calculation->amounts->fareDifference);
        self::assertSame('INR', $calculation->amounts->currency);

        $this->expectException(\DomainException::class);
        $calculation->addTicket($this->line('3', 1, 'USD'));
    }

    public function testConversionKeepsTheSum(): void
    {
        $converter = $this->createMock(ConverterInterface::class);
        $converter->method('convertCurrency')->willReturnCallback(static fn($from, $to, float $amount): float => ceil($amount * 5.55));
        $calculation = new AirExchangeCalculation();
        $calculation->addTicket($this->line('1', 7501));

        $calculation->convert($converter, 'KZT', new \DateTimeImmutable());

        $amounts = $calculation->amounts;
        self::assertSame('KZT', $amounts->currency);
        self::assertSame(41631.0, $amounts->total);
        self::assertEqualsWithDelta($amounts->total, $amounts->fareDifference + $amounts->taxDifference + $amounts->penalty, 0.001);
        self::assertEquals($amounts, $calculation->tickets[0]->amounts);
    }

    public function testOnlyAGuaranteedCalculationWithoutErrorsIsConfirmed(): void
    {
        $calculation = new AirExchangeCalculation();
        $calculation->guaranteed = true;
        self::assertFalse($calculation->canConfirm(), 'no tickets');

        $calculation->addTicket($this->line('1', 7501));
        self::assertTrue($calculation->canConfirm());

        $calculation->guaranteed = false;
        self::assertFalse($calculation->canConfirm());

        $calculation->guaranteed = true;
        $calculation->tickets[0]->errors[] = 'NO FARE';
        self::assertFalse($calculation->canConfirm());
        self::assertSame(['1: NO FARE'], $calculation->allErrors());
    }

    public function testExpiry(): void
    {
        $calculation = new AirExchangeCalculation();
        self::assertFalse($calculation->isExpired());
        $calculation->expiresIn(600);
        self::assertFalse($calculation->isExpired());
        self::assertTrue($calculation->isExpired(new \DateTimeImmutable('+11 minutes')));
    }
}
