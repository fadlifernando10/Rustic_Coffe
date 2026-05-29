<?php

function getMemberTier($points) {
    $points = (int) $points;

    if ($points >= 15000) {
        return 'Platinum';
    } elseif ($points >= 8000) {
        return 'Gold';
    } elseif ($points >= 3000) {
        return 'Silver';
    }

    return 'Bronze';
}

function getVoucherAmountsByTier($tier) {
    switch ($tier) {
        case 'Platinum':
            return [20000, 25000, 30000];
        case 'Gold':
            return [15000, 18000, 20000];
        case 'Silver':
            return [10000, 13000, 15000];
        case 'Bronze':
        default:
            return [5000, 7000, 10000];
    }
}

function getTierBadgeClass($tier) {
    switch ($tier) {
        case 'Platinum':
            return 'tier-platinum';
        case 'Gold':
            return 'tier-gold';
        case 'Silver':
            return 'tier-silver';
        case 'Bronze':
        default:
            return 'tier-bronze';
    }
}

function getNextTierInfo($points) {
    $points = (int) $points;

    if ($points >= 15000) {
        return [
            'current_tier' => 'Platinum',
            'next_tier' => 'Platinum',
            'current_min' => 15000,
            'next_min' => 15000,
            'remaining_points' => 0,
            'progress_percent' => 100
        ];
    }

    if ($points >= 8000) {
        $currentMin = 8000;
        $nextMin = 15000;
        $remaining = $nextMin - $points;
        $range = $nextMin - $currentMin;

        return [
            'current_tier' => 'Gold',
            'next_tier' => 'Platinum',
            'current_min' => $currentMin,
            'next_min' => $nextMin,
            'remaining_points' => $remaining,
            'progress_percent' => min(100, max(0, (($points - $currentMin) / $range) * 100))
        ];
    }

    if ($points >= 3000) {
        $currentMin = 3000;
        $nextMin = 8000;
        $remaining = $nextMin - $points;
        $range = $nextMin - $currentMin;

        return [
            'current_tier' => 'Silver',
            'next_tier' => 'Gold',
            'current_min' => $currentMin,
            'next_min' => $nextMin,
            'remaining_points' => $remaining,
            'progress_percent' => min(100, max(0, (($points - $currentMin) / $range) * 100))
        ];
    }

    $currentMin = 0;
    $nextMin = 3000;
    $remaining = $nextMin - $points;
    $range = $nextMin - $currentMin;

    return [
        'current_tier' => 'Bronze',
        'next_tier' => 'Silver',
        'current_min' => $currentMin,
        'next_min' => $nextMin,
        'remaining_points' => $remaining,
        'progress_percent' => min(100, max(0, ($points / $range) * 100))
    ];
}

function canRedeemVoucherAmount($points, $amount) {
    $tier = getMemberTier($points);
    $allowed = getVoucherAmountsByTier($tier);

    return in_array((int) $amount, $allowed, true);
}

function getTierBenefits($tier) {
    switch ($tier) {
        case 'Platinum':
            return [
                'Voucher tersedia: Rp20.000, Rp25.000, Rp30.000',
                'Prioritas promo tertinggi',
                'Status member Platinum'
            ];
        case 'Gold':
            return [
                'Voucher tersedia: Rp15.000, Rp18.000, Rp20.000',
                'Akses promo Gold',
                'Status member Gold'
            ];
        case 'Silver':
            return [
                'Voucher tersedia: Rp10.000, Rp13.000, Rp15.000',
                'Akses promo Silver',
                'Status member Silver'
            ];
        case 'Bronze':
        default:
            return [
                'Voucher tersedia: Rp5.000, Rp7.000, Rp10.000',
                'Mulai kumpulkan points untuk naik tier',
                'Status member Bronze'
            ];
    }
}

function getVoucherPointCost($amount) {
    switch ((int) $amount) {
        case 5000:  return 500;
        case 7000:  return 700;
        case 10000: return 1000;
        case 13000: return 1300;
        case 15000: return 1500;
        case 18000: return 1800;
        case 20000: return 2000;
        case 25000: return 2500;
        case 30000: return 3000;
        default:    return 0;
    }
}