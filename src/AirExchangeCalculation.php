<?php
declare(strict_types=1);

namespace Uiskz\Air;

/**
 * The price of the exchange of tickets to the chosen flights, and its result after the confirmation.
 *
 * A quote: nothing changes in the reservation until {@see AirExchangeProviderInterface::confirmExchange()}. The
 * application keeps it until the user confirms it, declines it or it expires
 * ({@see AirExchangeProviderInterface::cancelExchange()}).
 *
 * @package Uiskz\Air
 */
class AirExchangeCalculation
{
    /** Reservation code (PNR) */
    public string $reservationId = '';

    /** @var AirTicketReissue[] One line per ticket */
    public array $tickets = [];

    /** Sum of the lines */
    public AirExchangeAmounts $amounts;

    /**
     * The supplier guarantees the calculation. False until the provider is sure: only guaranteed exchanges are made.
     */
    public bool $guaranteed = false;

    /** Until when the supplier holds the calculation, ISO 8601 UTC; empty when it does not expire */
    public string $expiresAt = '';

    /** @var string[] Errors of the whole calculation */
    public array $errors = [];

    /** The reservation after the confirmation, as the supplier has it; null when it is not received */
    public ?AirReservation $reservation = null;

    /** What the provider needs for the confirmation */
    public mixed $providerData = null;

    public function __construct(string $reservationId = '')
    {
        $this->reservationId = $reservationId;
        $this->amounts = new AirExchangeAmounts();
    }

    /**
     * @throws \DomainException when the currency differs from the other tickets
     */
    public function addTicket(AirTicketReissue $ticket): void
    {
        $this->amounts = $this->amounts->plus($ticket->amounts);
        $this->tickets[] = $ticket;
    }

    /**
     * Whether the exchange may be made: every ticket is calculated and the supplier guarantees it.
     */
    public function canConfirm(): bool
    {
        return $this->guaranteed && $this->tickets !== [] && $this->allErrors() === [];
    }

    public function addError(string $error): void
    {
        $this->errors[] = $error;
    }

    /**
     * @return string[] of the calculation and of each ticket, the latter prefixed by the ticket number
     */
    public function allErrors(): array
    {
        $errors = $this->errors;
        foreach ($this->tickets as $ticket) {
            foreach ($ticket->errors as $error) {
                $errors[] = $ticket->number . ': ' . $error;
            }
        }

        return $errors;
    }

    /**
     * @return AirTicketReissue[] Lines the supplier exchanged
     */
    public function exchangedTickets(): array
    {
        return array_values(array_filter($this->tickets, static fn(AirTicketReissue $ticket): bool => $ticket->exchanged));
    }

    /**
     * Converts the amounts of the lines and sums them again.
     */
    public function convert(\Uiskz\Currency\ConverterInterface $converter, string $currency, \DateTimeInterface $date): void
    {
        $tickets = $this->tickets;
        $this->tickets = [];
        $this->amounts = new AirExchangeAmounts();
        foreach ($tickets as $ticket) {
            $ticket->amounts = $ticket->amounts->convert($converter, $currency, $date);
            $this->addTicket($ticket);
        }
    }

    public function expiresIn(int $seconds): void
    {
        $this->expiresAt = (new \DateTimeImmutable('+' . $seconds . ' seconds', new \DateTimeZone('UTC')))->format(DATE_ATOM);
    }

    public function isExpired(?\DateTimeImmutable $now = null): bool
    {
        return $this->expiresAt !== ''
            && new \DateTimeImmutable($this->expiresAt) <= ($now ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
    }
}
