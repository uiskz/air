<p align="center">
    <a href="https://uis.kz" target="_blank">
        <img src="https://uis.kz/wp-content/uploads/2023/03/logo.png" height="100px" alt="Universal Intelligent Solutions LLP">
    </a>
    <h1 align="center">UIS Air</h1>
    <br>
</p>

Common interfaces and types for Air content.

The package defines the contract every air content provider (GDS, airline NDC/direct connect,
consolidator API) implements, and the provider-independent types that flow through the booking
pipeline: search request and results, fare families, reservations, tickets and their accounting
lines. It builds on [uiskz/travel](https://github.com/uiskz/travel) (base provider, reservation,
traveler and fee types) and [uiskz/currency](https://github.com/uiskz/currency) (currency conversion).

REQUIREMENTS
------------

The minimum requirement by this project is PHP 8.3.

INSTALLATION
------------

```
composer require uiskz/air
```

PROVIDER CONTRACT
-----------------

A provider extends `Uiskz\Air\AirProvider` and implements `Uiskz\Air\AirProviderInterface`:

| Method                    | Purpose                                                      |
|---------------------------|--------------------------------------------------------------|
| `searchFlights()`         | Search for flights by `AirSearchRequest`                     |
| `getFareFamilies()`       | Load fare families (brands) for a selected option            |
| `getFareFamilyOptions()`  | Return the selected flight priced in each fare family        |
| `createReservation()`     | Book an option                                               |
| `retrieveReservation()`   | Read a booking by its identity (PNR locator, last name, ...) |
| `cancelReservation()`     | Cancel an unticketed booking                                 |
| `issueReservation()`      | Issue tickets                                                |
| `voidReservation()`       | VOID issued tickets                                          |

A provider whose API refunds tickets also implements the optional
`Uiskz\Air\AirRefundProviderInterface`:

| Method              | Purpose                                                        |
|---------------------|----------------------------------------------------------------|
| `calculateRefund()` | Calculate the refund of the selected tickets of a reservation  |
| `confirmRefund()`   | Refund the tickets of a calculation the user accepted          |
| `cancelRefund()`    | Drop a declined or expired calculation, release what was held  |

An application checks `$provider instanceof AirRefundProviderInterface` and tells the user to
refund at the supplier when it is not.

A provider whose API exchanges tickets also implements the optional
`Uiskz\Air\AirExchangeProviderInterface`:

| Method            | Purpose                                                                       |
|-------------------|-------------------------------------------------------------------------------|
| `checkExchange()` | Check whether the tickets may be exchanged and what may be changed in them    |
| `searchExchange()`| Search flights the tickets may be exchanged to                                |
| `calculateExchange()` | Calculate the exchange to a found option, nothing changes yet            |
| `confirmExchange()` | Exchange the tickets by the calculation                                     |
| `cancelExchange()` | Drop the calculation, the reservation stays as it is                          |

```php
use Uiskz\Air\AirProvider;
use Uiskz\Air\AirProviderInterface;
use Uiskz\Air\AirSearchRequest;
use Uiskz\Air\AirSearchResponse;

class MyAirlineProvider extends AirProvider implements AirProviderInterface
{
    public function searchFlights(AirSearchRequest $request): AirSearchResponse
    {
        $response = new AirSearchResponse();
        // call the provider API and map each result to an AirOption
        // $response->addOption($option, true);
        return $response;
    }

    // ...
}
```

TYPES
-----

**Search**

- `AirSearchRequest` — passengers (adults, children with ages, infants), service class, trips,
  refundable-only flag. Built from an array; the search type (one way, round trip,
  multi-directional) is derived from the trips.
- `AirSearchResponse` — found options plus filter data (carriers, airports, stops, price range);
  merges results of several providers and converts their amounts to the system currency.
- `AirOption` — a bookable offer: trips, prices, passenger fares, fare families and fees.
- `AirTrip`, `AirSegment` — itinerary of an option or a reservation.

**Fare families**

- `AirFareFamilies`, `AirFareFamily`, `AirFareFamilyService` — brands of a trip and the services
  they include (baggage, carry-on, meal, refund: included, chargeable or not available).
- `AirFareFamilyCombination` — a priced combination of brands across the trips of an option.

**Prices and fees**

- `AirPassengerFareDetails` — fare, taxes, discount, fees and grand total of one passenger
  category. A record holds the amounts of **one** passenger; totals of an option or a reservation
  multiply them by `passengerQty`.
- `AirTax` — a tax line. Besides provider taxes, the package shows hidden fees as taxes:
  `AD` root consolidator markup, `AW` service fees the viewer does not see as fees,
  `S2` markups of the agencies between the root and the viewer, `SD` the viewer's own markup.
- `Fees\AirFeeTaxes`, `Fees\PassengerFeesViewTrait` — build the viewer-dependent fee projection
  and the tax list of a booking for a given `FeeView` from uiskz/travel.

**Booking and ticketing**

- `AirCreateReservationParams` — parameters of `createReservation()`.
- `AirReservation` — booking: validating carrier, segments, passenger fares, tickets, ticketing
  time limit.
- `AirTicket` — a ticket or EMD with amounts, fees of every agency level and status
  (issued, refunded, void).
- `AirTicketFare` — accounting line of a ticket for one operation (sale or void), signed amounts.

**Refund**

- `AirRefundCalculation` — refund quote of the selected tickets of a reservation: one line per
  requested ticket, totals (paid, penalty, to refund) in one currency, `guaranteed` flag and
  errors. `addTicket()` adds a calculated line to the totals; a failed line stays in the list
  with its errors and is not counted. `hasErrors()` tells whether the refund can be confirmed as is.
- `AirTicketRefund` — refund of one ticket or EMD: paid fare and taxes, used (flown) fare, airline
  penalty, amount to refund, `guaranteed` (false when the airline answers REFUND NOT GUARANTEED)
  and errors. Providers extend it to parse their own answer.

A refund goes in two steps: the application calculates, shows the amounts to the user, keeps the
calculation, and then confirms or cancels it. A supplier that holds something between the steps
(an open refund in a stateful session, as Amadeus does) sets `AirRefundCalculation::$expiresAt`
(`expiresIn()`); the application cancels the calculation when the user declines it, when it
expires (`isExpired()`) and when it has errors. `confirmRefund()` marks the refunded lines
(`AirTicketRefund::$refunded`, `AirRefundCalculation::refundedTickets()`) and releases what was held.

Rules of `calculateRefund()`:

- it is a quote: nothing changes at the supplier or in the reservation object;
- one line per requested ticket number, in the requested order, even for a failed ticket;
- supplier errors are returned as data: a ticket's error in its line, an error of the whole
  request in `AirRefundCalculation::$errors`; exceptions are for programming errors only;
- the caller checks the selection beforehand (the tickets belong to the reservation and are issued);
- a provider that gets one amount for the whole booking (no amounts per ticket) shares it between
  the lines, so each refunded ticket has its own amounts.

`cancelRefund()` must not fail when there is nothing to release (already released, the supplier's
session expired): the application calls it whenever it drops a calculation.

```php
use Uiskz\Air\AirRefundCalculation;
use Uiskz\Air\AirRefundProviderInterface;
use Uiskz\Air\AirReservation;
use Uiskz\Air\AirTicketRefund;

class MyAirlineProvider extends AirProvider implements AirProviderInterface, AirRefundProviderInterface
{
    public function calculateRefund(AirReservation $reservation, array $ticketNumbers): AirRefundCalculation
    {
        $calculation = new AirRefundCalculation();
        $calculation->reservationId = $reservation->id;
        foreach ($ticketNumbers as $number) {
            $line = new AirTicketRefund();
            $line->number = $number;
            // ask the API; on failure: $line->errors[] = $message;
            $calculation->addTicket($line);
        }

        return $calculation;
    }

    public function confirmRefund(AirReservation $reservation, AirRefundCalculation $calculation): AirRefundCalculation
    {
        // ask the API to refund; on success mark the lines:
        foreach ($calculation->tickets as $line) {
            $line->refunded = !$line->hasErrors();
        }

        return $calculation;
    }

    public function cancelRefund(AirReservation $reservation, AirRefundCalculation $calculation): void
    {
        // nothing held between the steps
    }
}
```

**Exchange**

- `AirExchangeEligibility` — what may be changed in the tickets of a reservation: one line per requested
  ticket, the airlines the tickets may be exchanged to and errors. `isAllowed()` tells whether every
  ticket may be exchanged, `isPartlyAllowed()` that only some may: those are split into a reservation of
  their own first.
- `AirTicketExchange` — one ticket: may the dates and the route be changed, is there a penalty, the
  supplier's refusal in `errors`.
- `AirSegmentExchange` — the same for one flight of the ticket, when the supplier answers by flights.
- `AirExchangeCalculation` — what the exchange costs: one `AirTicketReissue` per ticket, the total as
  `AirExchangeAmounts` (fare and tax difference, penalty, amount to pay) and `guaranteed`: only a guaranteed
  calculation without errors is confirmed (`canConfirm()`).
- `AirExchangeSearchRequest` — what to search for the exchange: the tickets, the allowed airlines and the whole
  route as `AirExchangeTrip`: new points and date of the trips to change, `keep` for those that stay.

`checkExchange()` only asks: nothing changes at the supplier or in the reservation object. As in a refund,
there is a line for every requested ticket and supplier errors are data, not exceptions.

Models carry [swagger-php](https://github.com/zircote/swagger-php) attributes, so applications can
include them in their OpenAPI specification.

TESTS
-----

```
composer install
vendor/bin/phpunit
```

LICENSE
-------

MIT, see [LICENSE](LICENSE).
