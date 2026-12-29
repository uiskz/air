<?php
declare(strict_types=1);

namespace Uiskz\Air;

use Uiskz\Currency\ConverterInterface;

/**
 * What an exchange costs over the tickets already paid. A negative amount goes back to the passenger.
 *
 * @package Uiskz\Air
 */
class AirExchangeAmounts
{
    /** ISO currency of the amounts */
    public string $currency = '';

    /** Difference between the new and the old fare */
    public float $fareDifference = 0;

    /** Difference between the new and the old taxes */
    public float $taxDifference = 0;

    /** Airline penalty */
    public float $penalty = 0;

    /** Amount to pay: the differences and the penalty */
    public float $total = 0;

    /**
     * Amounts by the total to pay, the tax difference and the penalty: the rest of the total is the fare.
     */
    public static function ofTotal(string $currency, float $total, float $taxDifference, float $penalty): self
    {
        $amounts = new self();
        $amounts->currency = $currency;
        $amounts->total = $total;
        $amounts->taxDifference = $taxDifference;
        $amounts->penalty = $penalty;
        $amounts->fareDifference = round($total - $taxDifference - $penalty, 2);

        return $amounts;
    }

    /**
     * The amounts in another currency. They still add up to the total: the fare takes the rounding.
     */
    public function convert(ConverterInterface $converter, string $currency, \DateTimeInterface $date): self
    {
        if ($currency === $this->currency) {
            return clone $this;
        }
        $convert = fn(float $amount): float => $converter->convertCurrency($this->currency, $currency, $amount, $date);

        return self::ofTotal($currency, $convert($this->total), $convert($this->taxDifference), $convert($this->penalty));
    }

    /**
     * @throws \DomainException when the currencies differ: the totals are never mixed
     */
    public function plus(self $other): self
    {
        if ($this->currency !== '' && $this->currency !== $other->currency) {
            throw new \DomainException(sprintf('Currency %s differs from %s', $other->currency, $this->currency));
        }

        return self::ofTotal(
            $other->currency,
            $this->total + $other->total,
            $this->taxDifference + $other->taxDifference,
            $this->penalty + $other->penalty,
        );
    }
}
