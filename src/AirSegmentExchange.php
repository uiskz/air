<?php
declare(strict_types=1);

namespace Uiskz\Air;

use OpenApi\Attributes as OA;

/**
 * What may be changed in one flight of a ticket.
 *
 * @package Uiskz\Air
 */
#[OA\Schema(
    schema: 'AirSegmentExchange',
    description: 'What may be changed in one flight of a ticket',
)]
class AirSegmentExchange
{
    #[OA\Property(description: 'IATA code of the departure point', type: 'string', example: 'ALA')]
    public string $origin = '';

    #[OA\Property(description: 'IATA code of the arrival point', type: 'string', example: 'NQZ')]
    public string $destination = '';

    #[OA\Property(description: 'IATA code of the marketing airline', type: 'string', example: 'KC')]
    public string $carrier = '';

    #[OA\Property(type: 'string', example: '851')]
    public string $flightNumber = '';

    #[OA\Property(description: 'Local departure time, Y-m-d H:i:s; empty when unknown', type: 'string', example: '2027-01-10 10:00:00')]
    public string $departure = '';

    #[OA\Property(description: 'The date may be changed', type: 'boolean', example: true)]
    public bool $canChangeDates = false;

    #[OA\Property(description: 'The route may be changed', type: 'boolean', example: false)]
    public bool $canChangeRoute = false;

    #[OA\Property(description: 'The airline takes a penalty for the change', type: 'boolean', example: true)]
    public bool $hasPenalty = false;
}
