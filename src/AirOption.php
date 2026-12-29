<?php
declare(strict_types=1);

namespace Uiskz\Air;

use OpenApi\Attributes as OA;
use Ramsey\Uuid\Uuid;
use Uiskz\Air\Fees\AirFeeTaxes;
use Uiskz\Travel\Fees\FeeSlot;

/**
 * Base Air Option containing flight information and prices available for booking
 * @author Dmitriy Gritsenko <dg@uis.kz>
 * @package Uiskz\Air
 * @version 1.0.0
 */
#[OA\Schema(
    schema: 'AirOption',
    description: 'Air offer with flights and prices details available for booking',
    required: ['id', 'price', 'currency'],
    type: 'object',
)]
class AirOption
{
    /**
     * @var string
     */
    #[OA\Property(
        property: 'id',
        description: 'Unique option ID',
        type: 'string',
        example: '1234567890'
    )]
    public string $id = '';

    /**
     * @var float
     */
    public float $fare = 0.0;

    /**
     * @var float
     */
    public float $taxes = 0.0;

    /**
     * @var string
     */
    #[OA\Property(
        property: 'currency',
        description: 'Currency code of the current option',
        type: 'string',
        example: 'USD'
    )]
    public string $currency = '';

    protected float $currencyRate = 1.0;

    /**
     * @OA\Property(
     *     property="price",
     *     type="number",
     *     format = "float",
     *     description="Total option price for all passengers",
     *     example=150.15
     * )
     *
     * @var float
     */
    #[OA\Property(
        property: 'price',
        description: 'Total option price for all passengers',
        type: 'number',
        format: 'float',
        example: 150.15
    )]
    public float $price = 0.0;

    /**
     * @var float Consolidator markup
     */
    public float $consolidatorMarkup = 0;

    /**
     * @var float Consolidator service fee
     */
    public float $consolidatorServiceFee = 0;

    /**
     * @var float Viewer's own service fees (equals agentFee totals of the passengers)
     */
    public float $agencyServiceFee = 0.0;

    /**
     * @var float Service fees of the agencies above the viewer's direct agency
     */
    public float $providerServiceFee = 0.0;

    /**
     * @var float Root consolidator's own markups, set only when the consolidator is the viewer
     */
    public float $consolidatorHiddenFee = 0.0;

    /**
     * @var float Viewer's own markups (shown in tax SD)
     */
    public float $agencyHiddenFee = 0.0;

    /**
     * @var float Discount: shown, not subtracted from the price
     */
    public float $discount = 0;

    /**
     * @var AirTrip[]
     */
    #[OA\Property(
        property: 'trips',
        description: 'Option flight legs',
        type: 'array',
        items: new OA\Items(ref: '#/components/schemas/AirTrip')
    )]
    public array $trips = [];

    /**
     * @var string
     */
    #[OA\Property(
        property: 'carrier',
        description: 'Validating carrier code',
        type: 'string',
        example: 'LH'
    )]
    public string $carrier;

    public int $maxStops = 0;

    public string|null $familyID = null;

    public array $rules = [];

    /**
     * @var boolean
     */
    public bool $isRefundable = false;

    /**
     * @var boolean
     */
    public bool $isChangeable = false;

    /**
     *
     * @var boolean
     */
    public bool $hasBaggage = false;

    /**
     *  @var $packages AirFareFamilies
     */
    #[OA\Property(
        property: 'packages',
        ref: '#/components/schemas/BrandsData',
        description: 'Brands for the current option',
        type: 'object'
    )]
    public AirFareFamilies $packages;

    /**
     *
     * @var AncillaryServiceDTO[]
     */
    public array $extraCharges = [];

    /**
     * @var mixed Provider custom data required for booking
     */
    public mixed $providerData;

    /* @var AirPassengerFareDetails[] */
    public array $passengerInfos = [];

    /**
     * @var string[] Travel policy violation messages for this option
     */
    public array $policyViolations = [];

    public int|null $providerID = null;

    /**
     * @var string|null Provider mode
     */
    public string|null $mode = null;

    /**
     * @var string|null Provider name
     */
    public string|null $provider = null;

    /**
     * @var AirExchangeAmounts|null What the exchange of the tickets to this option costs, for all passengers; null in
     *                              an ordinary search
     */
    public ?AirExchangeAmounts $exchange = null;

    public function __construct()
    {
        $this->generateNewId();
        $this->packages = new AirFareFamilies();
    }

    public function __clone()
    {
        $trips = [];
        foreach ($this->trips as $trip) {
            $trips[] = clone $trip;
        }
        $this->trips = $trips;
        if (!empty($this->packages)) {
            $this->packages = clone $this->packages;
        }
    }

    public function generateNewId(): void
    {
        $this->id = Uuid::uuid4()->toString();
    }

    /**
     * Function adds the new trip to the current option
     * @param AirTrip $trip
     * @param int|null $key Index for the new leg
     */
    public function addTrip(AirTrip $trip, int|null $key = null): void
    {
        if ($this->maxStops < $trip->numberOfStops) {
            $this->maxStops = $trip->numberOfStops;
        }

        if (empty($key)) {
            $this->trips[] = $trip;
        } else {
            $this->trips[$key] = $trip;
        }
    }

    /**
     * Function returns total flight duration time in minutes
     */
    public function getDuration(): int
    {
        $duration = 0;
        foreach ($this->trips as $trip) {
            $duration += $trip->duration;
        }

        return $duration;
    }

    /**
     * Function returns maximum leg duration time in minutes
     */
    public function getMaxDuration(bool $hours = false): int
    {
        $duration = 0;
        foreach ($this->trips as $leg) {
            if ( $duration < $leg->duration ) {
                $duration = $leg->duration;
            }
        }
        return ($hours ? $duration / 60 : $duration);

    }


    public function setBrandsID(string $brandsID, AirSearchRequest|null $searchRQ = null): void
    {
        $this->familyID = $brandsID;
        $brandParts = explode(';', $brandsID);

        $oldPrice = $this->price;
        $this->price = 0;
        foreach ($this->packages->families as $tripIndex => $tripFamily) {
            $brandID = $brandParts[$tripIndex];
            foreach ($tripFamily as &$family) {
                if ($family->id === $brandID) {
                    $family->setSelected(true);
                    $this->price += $family->price;
                    if ($family->tripRef != -1) {
                        $trip = $this->trips[$family->tripRef - 1];
                        $trip->setBrandInfo($family);
                    }
                } else {
                    $family->setSelected(false);
                }
            }
        }

        if (!empty( $this->packages->combinations)) {
            foreach ($this->packages->combinations as &$combination) {
                $familyIDs = $combination->getFamilyIDs();
                if (empty(array_diff($familyIDs, $brandParts))) {
                    $combination->setSelected(true);
                    $this->setPrice($combination, $searchRQ);
                    break;
                }
            }
        }

        if (empty($this->price) && !empty($oldPrice)) {
            $this->price = $oldPrice;
        }

        \Yii::debug(print_r($this, true));
    }

    public function getAirportCodes(): array
    {
        $codes = [];
        foreach ($this->trips as $trip) {
            foreach ($trip->segments as $segment) {
                if (!in_array($segment->origin, $codes)) {
                    $codes[] = $segment->origin;
                }
                if (!in_array($segment->destination, $codes)) {
                    $codes[] = $segment->destination;
                }
            }
        }

        return $codes;
    }

    public function getPrice(): float
    {
        $price = $this->price;
        if (!empty($this->packages)) {
            if (!empty($this->packages->combinations)) {
                foreach ($this->packages->combinations as $combination) {
                    if ($combination->isSelected()) {
                        $price = $combination->price;
                        break;
                    }
                }
            } elseif (!empty($this->packages->families)) {
                $price = 0;
                foreach ($this->packages->families as $families) {
                    foreach ($families as $family) {
                        if ($family->isSelected()) {
                            $price += $family->price;
                        }
                    }
                }
            }
        }

        \Yii::info('Итоговая цена: ' . $price, __METHOD__);

        return $price;
    }

    /**
     * Checks if the given action has been already applied to the current option.
     *
     * @param string $action The action to check against the list of applied actions.
     * @return bool Returns true if the action is found in the list of applied actions, otherwise false.
     */
    public function actionApplied(string $action): bool
    {
        return in_array($action, $this->appliedActions);
    }

    /**
     * Adds or updates service fee information for the specified passenger type.
     *
     * @param string $passengerType The type of service fee to add or update.
     * @param float $amount The amount associated with the specified service fee type.
     * @return void
     */
    public function setServiceFeeInfo(string $passengerType, float $amount): void
    {
        $this->serviceFeeInfos[$passengerType] = $amount;
    }

    /**
     * Adds or updates service fee information for the specified passenger type.
     *
     * @param string $passengerType The type of service fee to add or update.
     * @param float $amount The amount associated with the specified service fee type.
     * @return void
     */
    public function setDiscountInfo(string $passengerType, float $amount): void
    {
        $this->discountInfos[$passengerType] = $amount;
    }

    /**
     * Adds or updates markup information for the specified passenger type.
     *
     * @param string $passengerType The type of service fee to add or update.
     * @param float $amount The amount associated with the specified service fee type.
     * @return void
     */
    public function setMarkupInfo(string $passengerType, float $amount): void
    {
        $this->markupInfos[$passengerType] = $amount;
    }

    public function clearAppliedActions(): void
    {
        $this->appliedActions = [];
        if (!empty($this->packages->combinations)) {
            foreach ($this->packages->combinations as &$combination) {
                $combination->clearAppliedActions();
            }
        }
    }

    public function hasServiceFees(): bool
    {
        return !empty($this->serviceFeeInfos);
    }

    public function hasMarkups(): bool
    {
        return !empty($this->markupInfos);
    }

    public function hasDiscounts(): bool
    {
        return !empty($this->discountInfos);
    }

    public function clearServiceFeesInfos(): void
    {
        $this->markupInfos = [];
        $this->serviceFeeInfos = [];
        $this->discountInfos = [];

        if (!empty($this->packages->combinations)) {
            foreach ($this->packages->combinations as &$combination) {
                $combination->clearServiceFeesInfos();
            }
        }
    }

    public function getServiceFeeInfos(): array
    {
        return $this->serviceFeeInfos;
    }

    public function getServiceMarkupInfos(): array
    {
        return $this->markupInfos;
    }

    public function getDiscounts(): array
    {
        return $this->discountInfos;
    }

    public function addAppliedAction(string $action): void
    {
        $this->appliedActions[] = $action;
    }

    public function setTripFareFamily(int $tripIndex, AirFareFamily $family, AirFareFamilyCombination $combination): void
    {
        $trip = $this->trips[$tripIndex];
        $trip->brandID = $family->id;
        $trip->brandName = $family->name;
        $trip->brandServices = $family->services;
        foreach ($trip->brandServices as $service) {
            if (AirFareFamilyService::TYPE_BAGGAGE == $service->type) {
                if (AirFareFamilyService::PAYMENT_INCLUDED == $service->paymentType) {
                    $this->hasBaggage = true;
                } else {
                    $this->hasBaggage = false;
                }

            }
        }

        $bookingClasses = $combination->getBookingClasses();
        foreach ($bookingClasses as $bookingClass) {
            if ($tripIndex == ($bookingClass['tripRef'] - 1) && !empty($trip->segments[$bookingClass['segmentRef'] - 1])) {
                $trip->segments[$bookingClass['segmentRef'] - 1]->bookingClass = $bookingClass['class'];
            }
        }

        $fareBasisCodes = $combination->getFareBasisCodes();
        foreach ($fareBasisCodes as $fareBasisCode) {
            if ($tripIndex == ($fareBasisCode['tripRef'] - 1) && !empty($trip->segments[$fareBasisCode['segmentRef'] - 1])) {
                $trip->segments[$fareBasisCode['segmentRef'] - 1]->fareBasis = $fareBasisCode['fareBasis'];
            }
        }

        $baggageInfos = $combination->getBaggageInfos();
        foreach ($baggageInfos as $baggageInfo) {
            if ($tripIndex == ($baggageInfo['tripRef'] - 1) && !empty($trip->segments[$baggageInfo['segmentRef'] - 1])) {
                $trip->segments[$baggageInfo['segmentRef'] - 1]->baggage = $baggageInfo['allowance'];
            }
        }

        if (method_exists($combination, 'getProviderData')) {
            $this->providerData = $combination->getProviderData();
        }

        $this->trips[$tripIndex] = $trip;
    }

    public function setPrice(AirFareFamilyCombination $combination, AirSearchRequest|null $searchRQ = null): void
    {
        if (!empty($combination->passengerInfos)) {
            $this->passengerInfos = $combination->passengerInfos;
            $this->fare = 0;
            $this->taxes = 0;
            $this->price = 0;
            foreach ($this->passengerInfos as &$passengerInfo) {
                /* @var AirPassengerFareDetails $passengerInfo */
                if (!empty($searchRQ)) {
                    if ('ADT' == $passengerInfo->passengerType) {
                        $passengerInfo->passengerQty = $searchRQ->adults;
                    } elseif ('CHD' == $passengerInfo->passengerType) {
                        $passengerInfo->passengerQty = $searchRQ->children;
                    } elseif ('INF' == $passengerInfo->passengerType) {
                        $passengerInfo->passengerQty = $searchRQ->infants;
                    }
                }
                $this->fare += $passengerInfo->fare * $passengerInfo->passengerQty;
                $this->taxes += $passengerInfo->totalTaxes * $passengerInfo->passengerQty;
                $passengerInfo->calculateGrandTotal();
                $this->price += $passengerInfo->grandTotal * $passengerInfo->passengerQty;
            }
        }
    }

    public function convertCurrency(string $code, float $rate): void
    {
        $this->currencyRate = $rate;
        $fare = 0;
        $taxes = 0;
        foreach ($this->passengerInfos as &$passengerInfo) {
            $passengerInfo->convertCurrency($code, $rate);
            $fare += $passengerInfo->fare * $passengerInfo->passengerQty;
            $taxes += $passengerInfo->totalTaxes * $passengerInfo->passengerQty;
        }
        $this->fare = $fare;
        $this->taxes = $taxes;
        $this->price = $this->fare + $this->taxes;
    }

    /**
     * Method cleans price from Service Fee and Markup.
     * @return void
     */
    public function cleanPrice(): void
    {
        $this->agencyServiceFee = 0.0;
        $this->providerServiceFee = 0.0;
        $this->consolidatorHiddenFee = 0.0;
        $this->agencyHiddenFee = 0.0;
        if (!empty($this->consolidatorServiceFee)) {
            $this->consolidatorServiceFee = 0;
        }
        if (!empty($this->consolidatorMarkup)) {
            $this->consolidatorMarkup = 0;
        }
        if (!empty($this->discount)) {
            $this->discount = 0;
        }
        $this->price = 0;
        foreach ($this->passengerInfos as &$passengerInfo) {
            $passengerInfo->cleanPrice();
            $this->price += $passengerInfo->total * $passengerInfo->passengerQty;
        }
        if (!empty($this->packages) && !empty($this->packages->combinations)) {
            foreach ($this->packages->combinations as $combination) {
                $combination->cleanPrice();
            }
        }
    }

    /**
     * Walks a rules tree and applies each folder to this option.
     *
     * @param array $rulesTree Rule folders as produced by the rules engine
     * @param string $operation Original operation passed to the folder applier (`book`, `issue`, …)
     * @param mixed $context Rules application context
     * @param callable(self, array, string, mixed): array $applyFolder
     * @return array Application log
     */
    public function applyRules(array $rulesTree, string $operation, mixed $context, callable $applyFolder): array
    {
        $log = [];
        foreach ($rulesTree as $folder) {
            $folderLog = $applyFolder($this, $folder, $operation, $context);
            $log = array_merge($log, $folderLog);
        }

        return $log;
    }

    /**
     * Applies travel-policy amount and class checks to this option.
     *
     * @param float|null $limitAmount Max allowed price, or null to skip the amount check
     * @param string $currency Currency code used in the amount-violation message
     * @param callable(self): void|null $validateClasses Optional class-restriction checker
     * @param bool $isRestrictive When true, $restrictAction is appended if any violations exist
     * @param string $restrictAction Value appended when the policy is restrictive
     */
    public function applyTravelPolicy(
        ?float $limitAmount,
        string $currency,
        ?callable $validateClasses,
        bool $isRestrictive,
        string $restrictAction
    ): void {
        $this->policyViolations = [];
        if ($limitAmount !== null && $this->getPrice() > $limitAmount) {
            $this->policyViolations[] = 'Сумма превышает установленный лимит для направления: ' . $limitAmount
                . ' ' . $currency;
        }
        if ($validateClasses !== null) {
            $validateClasses($this);
        }
        if (!empty($this->policyViolations) && $isRestrictive) {
            $this->policyViolations[] = $restrictAction;
        }
    }

    public function addPassengerInfos(array $fareInfos): void
    {
        foreach ($fareInfos as $fareInfo) {
            /* @var $fareInfo AirPassengerFareDetails */
            $this->addPassengerInfo($fareInfo);
        }
    }

    private function addPassengerInfo(AirPassengerFareDetails $fareInfo): void
    {
        $found = false;
        foreach ($this->passengerInfos as &$passengerInfo) {
            if ($passengerInfo->passengerType == $fareInfo->passengerType && $passengerInfo->type == $fareInfo->type) {
                $passengerInfo->merge($fareInfo);
                $found = true;
                break;
            }
        }

        if (!$found) {
            $this->passengerInfos[] = clone $fareInfo;
        }
    }

    /**
     * Puts a service fee into the passenger fare field of the given {@see FeeSlot}:
     * consolidator -> serviceFee, agency -> agentFee; a provider (upper agency) fee is hidden in
     * tax AW; a downstream fee has no field. The total stays fare plus taxes;
     * the fee counts in grandTotal.
     */
    protected function placeServiceFee(AirPassengerFareDetails $passengerInfo, string $slot, float $serviceFee): void
    {
        switch ($slot) {
            case FeeSlot::CONSOLIDATOR:
                $passengerInfo->serviceFee = $serviceFee;
                break;
            case FeeSlot::AGENCY:
                $passengerInfo->agentFee = $serviceFee;
                break;
            case FeeSlot::PROVIDER:
                $this->placeFeeTax($passengerInfo, AirTax::HIDDEN_SERVICE_FEE, $serviceFee);
                return;
            default:
                $passengerInfo->addExtraFee($serviceFee);
                return;
        }
        $passengerInfo->calculateGrandTotal();
    }

    /**
     * Shows a markup as the slot's tax ({@see AirFeeTaxes::markupTaxCode()}); a downstream markup
     * counts only in grandTotal.
     */
    protected function placeMarkup(AirPassengerFareDetails $passengerInfo, string $slot, float $markup, bool $ownerIsRoot): void
    {
        $code = AirFeeTaxes::markupTaxCode($slot, $ownerIsRoot);
        if ($code === null) {
            $passengerInfo->addExtraFee($markup);
            return;
        }

        $this->placeFeeTax($passengerInfo, $code, $markup);
    }

    /**
     * Adds a hidden fee to the passenger fare as a tax of the given code.
     */
    protected function placeFeeTax(AirPassengerFareDetails $passengerInfo, string $code, float $amount): void
    {
        $tax = $this->newFeeTax();
        $tax->code = $code;
        $tax->amount = $amount;
        $tax->currency = $this->currency;
        $passengerInfo->addTax($tax);
        $passengerInfo->calculateGrandTotal();
    }

    /**
     * Tax object used for markups shown as taxes; products may return their own subclass.
     */
    protected function newFeeTax(): AirTax
    {
        return new AirTax();
    }

    /**
     * Adds a service fee total to the option field of the given {@see FeeSlot}. A provider fee is
     * shown as tax AW ({@see placeServiceFee()}), so it adds up with the markups shown as taxes.
     */
    protected function addOptionServiceFee(string $slot, float $amount): void
    {
        switch ($slot) {
            case FeeSlot::CONSOLIDATOR:
                $this->consolidatorServiceFee += $amount;
                break;
            case FeeSlot::AGENCY:
                $this->agencyServiceFee += $amount;
                break;
            case FeeSlot::PROVIDER:
                $this->consolidatorMarkup += $amount;
                break;
        }
    }

    /**
     * Adds a markup total to the option fields: consolidatorMarkup holds every markup the viewer
     * sees as a tax, plus the root's own (consolidatorHiddenFee) or the viewer's own (agencyHiddenFee).
     */
    protected function addOptionHiddenFee(string $slot, float $amount, bool $viewerIsRoot): void
    {
        if ($slot === FeeSlot::DOWNSTREAM) {
            return;
        }
        $this->consolidatorMarkup += $amount;
        if ($slot === FeeSlot::CONSOLIDATOR && $viewerIsRoot) {
            $this->consolidatorHiddenFee += $amount;
        } elseif ($slot === FeeSlot::AGENCY) {
            $this->agencyHiddenFee += $amount;
        }
    }
}
