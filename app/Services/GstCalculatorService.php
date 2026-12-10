<?php

namespace App\Services;

use App\Models\BusinessProfile;
use App\Models\Customer;

class GstCalculatorService
{
    public const INDIAN_STATES = [
        '27' => 'Maharashtra',
        '29' => 'Karnataka',
        '24' => 'Gujarat',
        '07' => 'Delhi',
        '33' => 'Tamil Nadu',
        '36' => 'Telangana',
        '09' => 'Uttar Pradesh',
        '19' => 'West Bengal',
        '08' => 'Rajasthan',
        '23' => 'Madhya Pradesh',
        '06' => 'Haryana',
        '03' => 'Punjab',
        '32' => 'Kerala',
        '21' => 'Odisha',
        '10' => 'Bihar',
        '18' => 'Assam',
        '04' => 'Chandigarh',
        '30' => 'Goa',
    ];

    /**
     * Calculate CGST/SGST (intra-state) vs IGST (inter-state) breakdown.
     *
     * @return array{gst_type: string, cgst_amount: float, sgst_amount: float, igst_amount: float, place_of_supply: ?string}
     */
    public static function splitTax(
        float $taxAmount,
        BusinessProfile $business,
        ?Customer $customer = null,
        ?string $overridePlaceOfSupply = null
    ): array {
        $supplyState = trim((string) ($overridePlaceOfSupply ?: $customer?->state ?: $business->state ?: ''));
        $bizState = trim((string) ($business->state ?: ''));
        $bizCode = trim((string) ($business->state_code ?: ''));
        $custCode = trim((string) ($customer?->state_code ?: ''));

        if ($taxAmount <= 0) {
            return [
                'gst_type' => 'none',
                'cgst_amount' => 0.0,
                'sgst_amount' => 0.0,
                'igst_amount' => 0.0,
                'place_of_supply' => $supplyState ?: null,
            ];
        }

        $isInterState = false;
        if ($bizCode !== '' && $custCode !== '') {
            $isInterState = strcasecmp($bizCode, $custCode) !== 0;
        } elseif ($bizState !== '' && $supplyState !== '') {
            $isInterState = strcasecmp($bizState, $supplyState) !== 0;
        }

        if ($isInterState) {
            return [
                'gst_type' => 'inter_state',
                'cgst_amount' => 0.0,
                'sgst_amount' => 0.0,
                'igst_amount' => round($taxAmount, 2),
                'place_of_supply' => $supplyState ?: null,
            ];
        }

        $cgst = round($taxAmount / 2, 2);
        $sgst = round($taxAmount - $cgst, 2);

        return [
            'gst_type' => 'intra_state',
            'cgst_amount' => $cgst,
            'sgst_amount' => $sgst,
            'igst_amount' => 0.0,
            'place_of_supply' => $supplyState ?: ($bizState ?: null),
        ];
    }

    public static function stateCodeFor(?string $stateName): ?string
    {
        if (! $stateName) {
            return null;
        }
        foreach (self::INDIAN_STATES as $code => $name) {
            if (strcasecmp($name, trim($stateName)) === 0) {
                return $code;
            }
        }

        return null;
    }
}
