<?php
declare(strict_types=1);

namespace Uiskz\Air;

use OpenApi\Attributes as OA;

/**
 * What may be changed in one ticket: in the whole ticket and in each of its flights.
 *
 * @package Uiskz\Air
 */
#[OA\Schema(
    schema: 'AirTicketExchange',
    description: 'What may be changed in one ticket',
)]
class AirTicketExchange
{
    #[OA\Property(description: 'Ticket number', type: 'string', example: '4651234567890')]
    public string $number = '';

    #[OA\Property(description: 'Passenger as LAST FIRST', type: 'string', example: 'IVANOV IVAN')]
    public string $passengerName = '';

    #[OA\Property(description: 'The dates may be changed', type: 'boolean', example: true)]
    public bool $canChangeDates = false;

    #[OA\Property(description: 'The route may be changed', type: 'boolean', example: false)]
    public bool $canChangeRoute = false;

    #[OA\Property(description: 'The airline takes a penalty for the change', type: 'boolean', example: true)]
    public bool $hasPenalty = false;

    /**
     * @var AirSegmentExchange[]
     */
    #[OA\Property(description: 'Flights of the ticket; empty when the supplier answers for the ticket only', type: 'array', items: new OA\Items(ref: '#/components/schemas/AirSegmentExchange'))]
    public array $segments = [];

    /**
     * @var string[]
     */
    #[OA\Property(description: 'Why the supplier refused the ticket; empty when it answered', type: 'array', items: new OA\Items(type: 'string'))]
    public array $errors = [];

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function isAllowed(): bool
    {
        return !$this->hasErrors() && ($this->canChangeDates || $this->canChangeRoute);
    }
}
