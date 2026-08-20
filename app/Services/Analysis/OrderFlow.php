<?php

namespace App\Services\Analysis;

/**
 * Interprets end-of-day outstanding bids/offers.
 *
 * Crucially, imbalance is only reported as CONFIRMED when the price actually
 * responded in the same direction on non-negligible executed volume. A large
 * bid queue while price falls on thin trading is treated as UNCONFIRMED (e.g.
 * sellers being absorbed / stale orders) rather than a bullish signal.
 */
final class OrderFlow
{
    /**
     * @return array{
     *     imbalance: float|null, state: string|null, confirmed: bool,
     *     detail: string
     * }
     */
    public function compute(?int $bids, ?int $offers, ?float $priceChangePct, ?int $normalVolume): array
    {
        $total = ($bids ?? 0) + ($offers ?? 0);

        if ($total <= 0) {
            return ['imbalance' => null, 'state' => null, 'confirmed' => false, 'detail' => 'No resting orders reported.'];
        }

        $imbalance = round((($bids ?? 0) - ($offers ?? 0)) / $total, 3);

        $state = match (true) {
            $imbalance > 0.2 => 'buyer_heavy',
            $imbalance < -0.2 => 'seller_heavy',
            default => 'balanced',
        };

        // "Non-negligible" executed activity: any normal-board volume traded.
        $hasVolume = ($normalVolume ?? 0) > 0;
        $priceUp = $priceChangePct !== null && $priceChangePct > 0;
        $priceDown = $priceChangePct !== null && $priceChangePct < 0;

        $confirmed = false;
        $detail = '';

        if ($state === 'buyer_heavy') {
            $confirmed = $hasVolume && $priceUp;
            $detail = $confirmed
                ? 'Bid-heavy and price rose on real volume - buying is being acted on.'
                : ($priceDown
                    ? 'Bid-heavy but price fell - resting bids are absorbing selling, not lifting price (unconfirmed).'
                    : 'Bid-heavy but price did not respond on meaningful volume (unconfirmed).');
        } elseif ($state === 'seller_heavy') {
            $confirmed = $hasVolume && $priceDown;
            $detail = $confirmed
                ? 'Offer-heavy and price fell on real volume - selling is being acted on.'
                : ($priceUp
                    ? 'Offer-heavy but price rose - offers are being absorbed by demand (unconfirmed).'
                    : 'Offer-heavy but price did not respond on meaningful volume (unconfirmed).');
        } else {
            $detail = 'Bids and offers are broadly balanced.';
        }

        return [
            'imbalance' => $imbalance,
            'state' => $state,
            'confirmed' => $confirmed,
            'detail' => $detail,
        ];
    }
}
