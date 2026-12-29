<?php
declare(strict_types=1);

namespace Uiskz\Air;

/**
 * The exchange of one ticket: what it costs and, after the confirmation, the new ticket.
 *
 * @package Uiskz\Air
 */
class AirTicketReissue
{
    /** Number of the ticket to exchange */
    public string $number = '';

    /** Passenger as LAST FIRST */
    public string $passengerName = '';

    public AirExchangeAmounts $amounts;

    /** The ticket keeps its number, only the flights in it change */
    public bool $revalidation = false;

    /** The supplier exchanged the ticket */
    public bool $exchanged = false;

    /** Number of the new ticket; the same after a revalidation, empty when the supplier did not tell it */
    public string $newNumber = '';

    /** @var string[] Why the ticket was not calculated or not exchanged */
    public array $errors = [];

    public function __construct(string $number = '')
    {
        $this->number = $number;
        $this->amounts = new AirExchangeAmounts();
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}
