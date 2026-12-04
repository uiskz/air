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
