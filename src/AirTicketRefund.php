<?php
declare(strict_types=1);

namespace Uiskz\Air;

use OpenApi\Attributes as OA;

/**
 * Refund calculation of one ticket or EMD: what was paid, what the airline keeps and what goes back.
 *
 * A provider extends it when it parses its own answer (e.g. Amadeus Ticket_InitRefund) and fills
 * the amounts in the currency of the calculation. A ticket that the provider cannot calculate
 * keeps its number and gets an error: the other tickets of the calculation stay valid.
 *
 * @package Uiskz\Air
 */
#[OA\Schema(
    schema: 'AirTicketRefund',
    description: 'Refund calculation of one ticket or EMD',
)]
class AirTicketRefund
{
    #[OA\Property(description: 'Ticket or EMD number', type: 'string', example: '4651234567890')]
    public string $number = '';

    #[OA\Property(description: 'Document type', type: 'string', enum: [AirTicket::TYPE_TICKET, AirTicket::TYPE_EMD], example: AirTicket::TYPE_TICKET)]
    public string $type = AirTicket::TYPE_TICKET;

    #[OA\Property(description: 'Passenger as LAST FIRST', type: 'string', example: 'IVANOV IVAN')]
    public string $passengerName = '';

    #[OA\Property(description: 'ISO currency of the amounts', type: 'string', example: 'KZT')]
    public string $currency = '';

    #[OA\Property(description: 'Fare of the ticket', type: 'number', format: 'float', example: 37350)]
    public float $baseFare = 0;

    #[OA\Property(description: 'Taxes of the ticket', type: 'number', format: 'float', example: 4832)]
    public float $taxAmount = 0;

    #[OA\Property(description: 'Paid for the ticket: fare and taxes', type: 'number', format: 'float', example: 42182)]
    public float $totalAmount = 0;

    #[OA\Property(description: 'Fare of the flown coupons, not refunded', type: 'number', format: 'float', example: 0)]
    public float $usedAmount = 0;

    #[OA\Property(description: 'Airline refund penalty', type: 'number', format: 'float', example: 10000)]
    public float $penaltyAmount = 0;

    #[OA\Property(description: 'Amount the airline returns', type: 'number', format: 'float', example: 32182)]
    public float $refundAmount = 0;

    #[OA\Property(description: 'False when the airline marks the refund as not guaranteed (it may change on confirmation)', type: 'boolean', example: true)]
    public bool $guaranteed = true;

    #[OA\Property(description: 'The refund of the ticket was confirmed by the supplier', type: 'boolean', example: false)]
    public bool $refunded = false;

    #[OA\Property(description: 'Why the ticket was not calculated or not refunded; empty when it was', type: 'array', items: new OA\Items(type: 'string'))]
    public array $errors = [];

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}
