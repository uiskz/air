<?php
declare(strict_types=1);

namespace Uiskz\Air;

use OpenApi\Attributes as OA;

/**
 * What may be changed in the tickets of a reservation, the answer of
 * {@see AirExchangeProviderInterface::checkExchange()}: one line per requested ticket.
 *
 * @package Uiskz\Air
 */
#[OA\Schema(
    schema: 'AirExchangeEligibility',
    description: 'What may be changed in the tickets of a reservation',
)]
class AirExchangeEligibility
{
    #[OA\Property(description: 'Reservation code (PNR)', type: 'string', example: 'ABC123')]
    public string $reservationId = '';

    /**
     * @var AirTicketExchange[]
     */
    #[OA\Property(description: 'Answer for each requested ticket', type: 'array', items: new OA\Items(ref: '#/components/schemas/AirTicketExchange'))]
    public array $tickets = [];

    /**
     * @var string[]
     */
    #[OA\Property(description: 'IATA codes of the airlines the tickets may be exchanged to; empty when the supplier names none', type: 'array', items: new OA\Items(type: 'string', example: 'KC'))]
    public array $carriers = [];

    /**
     * @var string[]
     */
    #[OA\Property(description: 'Errors of the whole check (no access, no answer, exchange not supported...)', type: 'array', items: new OA\Items(type: 'string'))]
    public array $errors = [];

    public function addError(string $error): void
    {
        $this->errors[] = $error;
    }

    public function findTicket(string $number): ?AirTicketExchange
    {
        foreach ($this->tickets as $ticket) {
            if ($ticket->number === $number) {
                return $ticket;
            }
        }

        return null;
    }

    /**
     * True when the check did not fail and every ticket may be exchanged: a reservation is exchanged as a whole.
     */
    public function isAllowed(): bool
    {
        return $this->errors === [] && $this->tickets !== [] && count($this->allowedTickets()) === count($this->tickets);
    }

    /**
     * True when only some of the tickets may be exchanged: they are split into a reservation of their own first.
     */
    public function isPartlyAllowed(): bool
    {
        return $this->errors === [] && $this->allowedTickets() !== [] && !$this->isAllowed();
    }

    /**
     * @return AirTicketExchange[]
     */
    private function allowedTickets(): array
    {
        return array_filter($this->tickets, static fn(AirTicketExchange $ticket): bool => $ticket->isAllowed());
    }
}
