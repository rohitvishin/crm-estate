<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Numeric inputs are authoritative and derived values are calculated using integer cents.
 * Stamp-duty basis and displayed-total composition are configurable in config/booking.php.
 */
class BookingPricingService
{
    public function calculate(array $input): array
    {
        $values = [
            'agreement_value' => $this->toCents($input['agreement_value']),
            'tds_amount' => $this->toCents($input['tds_amount']),
            'gst_amount' => $this->toCents($input['gst_amount']),
            'other_charges' => $this->toCents($input['other_charges']),
            'other_charges_gst' => $this->toCents($input['other_charges_gst']),
        ];
        $stampBasisPoints = $this->toBasisPoints($input['stamp_duty_percentage']);
        $stampBasis = config('booking.pricing.stamp_duty_basis', 'agreement_value');
        $stampBaseCents = $values[$stampBasis] ?? $values['agreement_value'];
        $stamp = $this->percentageOf($stampBaseCents, $stampBasisPoints);
        $components = config('booking.pricing.display_components', ['agreement_value', 'gst_amount', 'other_charges', 'other_charges_gst', 'stamp_duty_amount']);
        $values['stamp_duty_amount'] = $stamp;
        $displayTotal = 0;
        foreach ($components as $component) {
            $displayTotal += $values[$component] ?? 0;
        }
        $tdsTreatment = config('booking.pricing.tds_treatment', 'separate');
        if ($tdsTreatment === 'add') {
            $displayTotal += $values['tds_amount'];
        } elseif ($tdsTreatment === 'deduct') {
            $displayTotal -= $values['tds_amount'];
        }

        return [
            'agreement_value' => $this->fromCents($values['agreement_value']),
            'tds_amount' => $this->fromCents($values['tds_amount']),
            'gst_amount' => $this->fromCents($values['gst_amount']),
            'other_charges' => $this->fromCents($values['other_charges']),
            'other_charges_gst' => $this->fromCents($values['other_charges_gst']),
            'stamp_duty_percentage' => $input['stamp_duty_percentage'],
            'stamp_duty_amount' => $this->fromCents($stamp),
            'display_agreement_value' => $this->fromCents($displayTotal),
        ];
    }

    public function toCents(string|int|float $amount): int
    {
        $value = trim((string) $amount);
        if (! preg_match('/^\d{1,13}(?:\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException('Invalid non-negative monetary amount.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    public function fromCents(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function toBasisPoints(string|int|float $percentage): int
    {
        $value = trim((string) $percentage);
        if (! preg_match('/^\d{1,3}(?:\.\d{1,4})?$/', $value)) {
            throw new InvalidArgumentException('Invalid percentage.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole * 10000) + (int) str_pad($fraction, 4, '0');
    }

    private function percentageOf(int $cents, int $basisPoints): int
    {
        $denominator = 1_000_000;
        $whole = intdiv($cents, $denominator) * $basisPoints;
        $remainder = $cents % $denominator;
        $fraction = intdiv(($remainder * $basisPoints) + intdiv($denominator, 2), $denominator);

        return $whole + $fraction;
    }
}