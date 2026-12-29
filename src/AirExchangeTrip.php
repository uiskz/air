<?php
declare(strict_types=1);

namespace Uiskz\Air;

/**
 * One trip of the route in the search for an exchange: a flight or several connected ones.
 *
 * @package Uiskz\Air
 */
class AirExchangeTrip
{
    /**
     * @param string $origin IATA code to search from
     * @param string $destination IATA code to search to
     * @param string $date Date to search for, Y-m-d
     * @param string[] $originalPoints Points of the trip as it is in the tickets now, connections included
     * @param bool $keep The flights of the trip stay as they are
     * @param string[] $originalDates Departure date of each flight of the trip as it is in the tickets now, Y-m-d
     */
    public function __construct(
        public string $origin,
        public string $destination,
        public string $date,
        public array $originalPoints,
        public bool $keep = false,
        public array $originalDates = [],
    ) {
    }
}
