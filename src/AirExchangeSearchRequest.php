<?php
declare(strict_types=1);

namespace Uiskz\Air;

/**
 * What to search instead of the flights of issued tickets.
 *
 * @package Uiskz\Air
 */
class AirExchangeSearchRequest
{
    /**
     * @var string[] Numbers of the tickets to exchange
     */
    public array $ticketNumbers = [];

    /**
     * @var string[] IATA codes of the airlines the tickets may be exchanged to; empty when any
     */
    public array $carriers = [];

    /**
     * @var AirExchangeTrip[] The whole route still to fly, in its order: the trips to change and the trips to keep
     */
    public array $trips = [];
}
