<?php

/** Deterministic, explainable ranking for exact blood-group donor discovery. */
final class DonorMatchingService
{
    public const MODE_EXACT = 'EXACT_MATCH';

    public static function isBloodGroupCompatible(string $donor, string $requested, string $mode = self::MODE_EXACT): bool
    {
        return $mode === self::MODE_EXACT
            && is_valid_blood_group($donor)
            && is_valid_blood_group($requested)
            && $donor === $requested;
    }

    /** Adds a score and reasons without exposing private profile fields. */
    public static function score(array $donor, string $requestedBlood, string $district = '', string $station = ''): array
    {
        $blood = (string) ($donor['blood_group'] ?? '');
        if (!self::isBloodGroupCompatible($blood, $requestedBlood)) {
            return [];
        }

        $score = 60;
        $breakdown = ['blood_group' => 60, 'availability' => 25, 'location' => 0];
        $reasons = ['Exact blood-group match', 'Donor marked available'];
        $donorDistrict = trim((string) ($donor['district'] ?? ''));
        $donorStation = trim((string) ($donor['police_station'] ?? ''));
        if ($station !== '' && $donorStation !== '' && strcasecmp($station, $donorStation) === 0) {
            $breakdown['location'] = 15;
            $reasons[] = 'Same police station';
        } elseif ($district !== '' && $donorDistrict !== '' && strcasecmp($district, $donorDistrict) === 0) {
            $breakdown['location'] = 10;
            $reasons[] = 'Same district';
        } else {
            $reasons[] = 'Location match unavailable';
        }
        $score += $breakdown['availability'] + $breakdown['location'];
        $donor['match_score'] = $score;
        $donor['match_score_breakdown'] = $breakdown;
        $donor['match_reasons'] = $reasons;
        $donor['availability_status'] = 'AVAILABLE';
        return $donor;
    }
}
