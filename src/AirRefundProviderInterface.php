<?php
declare(strict_types=1);

namespace Uiskz\Air;

/**
 * Air provider that refunds issued tickets through its API.
 *
 * Optional: a provider implements it besides {@see AirProviderInterface} only when its API
 * refunds. An application checks `instanceof` and tells the user to refund at the supplier otherwise.
 *
 * A refund goes in two steps: {@see calculateRefund()} quotes the selected tickets, the user sees the
 * amounts, then the application calls {@see confirmRefund()} or, when the user declines or the
 * calculation expires, {@see cancelRefund()}. A supplier may hold something between the steps (an
 * open refund in a stateful session): it sets {@see AirRefundCalculation::$expiresAt}, and
 * {@see cancelRefund()} releases what it holds.
 *
 * @package Uiskz\Air
 */
interface AirRefundProviderInterface
{
    /**
     * Calculates the refund of the selected tickets of an issued reservation.
     *
     * The calculation is a quote: nothing is refunded and the reservation object is left as it is.
     *
     * The result has one line per requested ticket, in the order of `$ticketNumbers`, with its
     * number even when it failed. Errors are data, not exceptions: an error of one ticket goes to
     * that line's {@see AirTicketRefund::$errors}, an error of the whole request (no session,
     * reservation not found) to {@see AirRefundCalculation::$errors}.
     *
     * The application checks the selection before the call: the numbers belong to the reservation
     * and the tickets are issued. A calculation with errors is not confirmed: the application
     * cancels it at once.
     *
     * @param AirReservation $reservation Issued reservation as the application stores it
     * @param string[] $ticketNumbers Numbers of the tickets and EMDs to refund, at least one
     * @return AirRefundCalculation Calculation of the selected tickets
     */
    public function calculateRefund(AirReservation $reservation, array $ticketNumbers): AirRefundCalculation;

    /**
     * Refunds the tickets of a calculation the user accepted, and releases what the supplier held for it.
     *
     * Marks each refunded line {@see AirTicketRefund::$refunded}; a line the supplier did not refund
     * gets an error. The amounts are those of the calculation. Supplier errors are data, as in
     * {@see calculateRefund()}.
     *
     * @param AirReservation $reservation The reservation of the calculation
     * @param AirRefundCalculation $calculation The calculation {@see calculateRefund()} returned, without errors
     * @return AirRefundCalculation The calculation with the refunded lines
     */
    public function confirmRefund(AirReservation $reservation, AirRefundCalculation $calculation): AirRefundCalculation;

    /**
     * Drops a calculation the user declined or that expired, releasing what the supplier held for it.
     * Nothing is refunded. Must not fail when there is nothing to release (already released, the
     * supplier's session expired).
     */
    public function cancelRefund(AirReservation $reservation, AirRefundCalculation $calculation): void;
}
