<?php
declare(strict_types=1);

namespace Uiskz\Air;

use OpenApi\Attributes as OA;

/**
 * Refund calculation of the selected tickets of a reservation.
 *
 * The calculation is a quote: it does not change the reservation and the tickets. A provider fills
 * it by {@see AirRefundProviderInterface::calculateRefund()}, one line per requested ticket, and
 * may extend it to keep its own data for the confirmation. The application keeps the calculation
 * until the user confirms it ({@see AirRefundProviderInterface::confirmRefund()}), declines it or it
 * expires ({@see AirRefundProviderInterface::cancelRefund()}).
 *
 * Totals are the sums of the calculated lines: {@see addTicket()} adds a line without errors to
 * them. A provider that refunds the reservation as a whole and gets one amount for it (no amounts
 * per ticket) adds the lines and then sets the totals itself.
 *
 * @package Uiskz\Air
 */
#[OA\Schema(
    schema: 'AirRefundCalculation',
    description: 'Refund calculation of the selected tickets of a reservation',
)]
class AirRefundCalculation
{
    #[OA\Property(description: 'Reservation code (PNR)', type: 'string', example: 'ABC123')]
    public string $reservationId = '';

    /**
     * @var AirTicketRefund[]
     */
    #[OA\Property(description: 'Calculation of each requested ticket', type: 'array', items: new OA\Items(ref: '#/components/schemas/AirTicketRefund'))]
    public array $tickets = [];

    #[OA\Property(description: 'ISO currency of the totals, the currency of the first calculated ticket', type: 'string', example: 'KZT')]
    public string $currency = '';

    #[OA\Property(description: 'Paid for the calculated tickets', type: 'number', format: 'float', example: 42182)]
    public float $totalAmount = 0;

    #[OA\Property(description: 'Airline penalties of the calculated tickets', type: 'number', format: 'float', example: 10000)]
    public float $penaltyAmount = 0;

    #[OA\Property(description: 'Amount the airline returns for the calculated tickets', type: 'number', format: 'float', example: 32182)]
    public float $refundAmount = 0;

    #[OA\Property(description: 'False when the refund of any ticket is not guaranteed', type: 'boolean', example: true)]
    public bool $guaranteed = true;

    #[OA\Property(
        description: 'Until when the supplier holds the calculation, ISO 8601 UTC; empty when it does not expire. Confirm it before, after it is cancelled',
        type: 'string',
        example: '2026-12-15T10:15:00+00:00'
    )]
    public string $expiresAt = '';

    #[OA\Property(description: 'Errors of the whole calculation (no access, reservation not found, refund not supported...)', type: 'array', items: new OA\Items(type: 'string'))]
    public array $errors = [];

    /**
     * Adds the line of a ticket. A line without errors is added to the totals; a line in another
     * currency than the calculation gets an error instead, the totals are never mixed.
     */
    public function addTicket(AirTicketRefund $ticket): void
    {
        $this->tickets[] = $ticket;
        if ($ticket->hasErrors()) {
            return;
        }

        if ($this->currency === '') {
            $this->currency = $ticket->currency;
        } elseif ($ticket->currency !== $this->currency) {
            $ticket->errors[] = sprintf('Currency %s differs from the calculation currency %s', $ticket->currency, $this->currency);

            return;
        }

        $this->totalAmount += $ticket->totalAmount;
        $this->penaltyAmount += $ticket->penaltyAmount;
        $this->refundAmount += $ticket->refundAmount;
        $this->guaranteed = $this->guaranteed && $ticket->guaranteed;
    }

    /**
     * Holds the calculation for the given time from now.
     */
    public function expiresIn(int $seconds, ?\DateTimeImmutable $now = null): void
    {
        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->expiresAt = $now->setTimezone(new \DateTimeZone('UTC'))->modify('+' . $seconds . ' seconds')->format(DATE_ATOM);
    }

    public function isExpired(?\DateTimeImmutable $now = null): bool
    {
        if ($this->expiresAt === '') {
            return false;
        }
        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return new \DateTimeImmutable($this->expiresAt) <= $now;
    }

    /**
     * @return AirTicketRefund[] Lines the supplier refunded
     */
    public function refundedTickets(): array
    {
        return array_values(array_filter($this->tickets, static fn(AirTicketRefund $ticket): bool => $ticket->refunded));
    }

    /**
     * Sums the totals again from the lines, after their amounts or errors changed (e.g. by the confirmation).
     */
    public function refreshTotals(): void
    {
        $tickets = $this->tickets;
        $this->tickets = [];
        $this->currency = '';
        $this->totalAmount = 0;
        $this->penaltyAmount = 0;
        $this->refundAmount = 0;
        $this->guaranteed = true;
        foreach ($tickets as $ticket) {
            $this->addTicket($ticket);
        }
    }

    public function addError(string $error): void
    {
        $this->errors[] = $error;
    }

    public function findTicket(string $number): ?AirTicketRefund
    {
        foreach ($this->tickets as $ticket) {
            if ($ticket->number === $number) {
                return $ticket;
            }
        }

        return null;
    }

    /**
     * True when the calculation or any of its tickets failed: such a refund cannot be confirmed as is.
     */
    public function hasErrors(): bool
    {
        if ($this->errors !== []) {
            return true;
        }
        foreach ($this->tickets as $ticket) {
            if ($ticket->hasErrors()) {
                return true;
            }
        }

        return false;
    }

    /**
     * All errors: of the calculation and of each ticket, the latter prefixed by the ticket number.
     *
     * @return string[]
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
}
