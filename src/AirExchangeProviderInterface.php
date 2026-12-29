<?php
declare(strict_types=1);

namespace Uiskz\Air;

/**
 * Air provider that exchanges issued tickets through its API.
 *
 * Optional: a provider implements it besides {@see AirProviderInterface} only when its API exchanges
 * tickets. An application checks `instanceof` and tells the user to exchange at the supplier otherwise.
 *
 * @package Uiskz\Air
 */
interface AirExchangeProviderInterface
{
    /**
     * Checks whether the tickets of an issued reservation may be exchanged and what may be changed in them.
     *
     * Only asks: nothing changes at the supplier or in the reservation object.
     *
     * The result has one line per requested ticket, in the order of `$ticketNumbers`, with its number even
     * when the check failed. Errors are data, not exceptions: the supplier's refusal of one ticket goes to
     * that line's {@see AirTicketExchange::$errors}, an error of the whole request (no access, no answer)
     * to {@see AirExchangeEligibility::$errors}.
     *
     * The application checks the selection before the call: the numbers belong to the reservation and the
     * tickets are issued. EMDs are not passed.
     *
     * @param AirReservation $reservation Issued reservation as the application stores it
     * @param string[] $ticketNumbers Numbers of the tickets, at least one
     */
    public function checkExchange(AirReservation $reservation, array $ticketNumbers): AirExchangeEligibility;

    /**
     * Searches flights the tickets may be exchanged to.
     *
     * Only asks: nothing changes at the supplier or in the reservation object. The trips of an option go in the
     * order of the request, the kept ones included. No flights is an empty list of options; a refusal or no
     * answer of the supplier goes to {@see SearchResponse::$errors}.
     *
     * The application checks before the call that the tickets let make the changes ({@see checkExchange()}).
     */
    public function searchExchange(AirReservation $reservation, AirExchangeSearchRequest $request): AirSearchResponse;

    /**
     * Calculates the exchange of the tickets to the flights of an option of {@see searchExchange()}.
     *
     * A quote: nothing changes in the reservation. The result has one line per requested ticket. Errors are data,
     * not exceptions. {@see AirExchangeCalculation::$guaranteed} is true only when the supplier calculated every
     * ticket by itself and guarantees the amounts; otherwise the application sends the user to the support.
     *
     * A supplier may hold something until the answer of the user (a session with the new flights): it sets
     * {@see AirExchangeCalculation::$expiresAt}. A calculation that cannot be confirmed holds nothing.
     */
    public function calculateExchange(AirReservation $reservation, AirExchangeSearchRequest $request, AirOption $option): AirExchangeCalculation;

    /**
     * Exchanges the tickets by a calculation the user accepted, and releases what the supplier held for it.
     *
     * Marks each exchanged line {@see AirTicketReissue::$exchanged} with the number of the new ticket and returns the
     * reservation as it became; a line that is not exchanged gets an error. When nothing is exchanged and there is
     * only an error of the calculation, the reservation stays as it was.
     */
    public function confirmExchange(AirReservation $reservation, AirExchangeCalculation $calculation): AirExchangeCalculation;

    /**
     * Drops a calculation the user declined or that expired. The reservation stays as it is. Must not fail when there
     * is nothing to release.
     */
    public function cancelExchange(AirReservation $reservation, AirExchangeCalculation $calculation): void;
}
