<?php
// Lightweight, database-free checks: php backend/tests/matching.php
function is_valid_blood_group($value): bool
{
    return is_string($value) && in_array($value, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true);
}
require_once __DIR__ . '/../services/DonorMatchingService.php';

$groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
foreach ($groups as $donor) {
    foreach ($groups as $requested) {
        $expected = $donor === $requested;
        if (DonorMatchingService::isBloodGroupCompatible($donor, $requested) !== $expected) {
            throw new RuntimeException("Exact compatibility failed: $donor -> $requested");
        }
    }
}
foreach (['', 'A', 'O++', 'x+', 'ABO'] as $invalid) {
    if (DonorMatchingService::isBloodGroupCompatible($invalid, 'A+')) {
        throw new RuntimeException('Invalid donor blood group was accepted');
    }
}
if (DonorMatchingService::isBloodGroupCompatible('A+', 'A+', 'RBC_COMPATIBILITY')) {
    throw new RuntimeException('Unsupported compatibility mode was accepted');
}

$base = ['blood_group' => 'O+', 'district' => 'Dhaka', 'police_station' => 'Dhanmondi', 'available_for_donation' => 1];
$sameStation = DonorMatchingService::score($base, 'O+', 'Dhaka', 'Dhanmondi');
$sameDistrict = DonorMatchingService::score($base, 'O+', 'Dhaka', 'Gulshan');
$unknownLocation = DonorMatchingService::score($base, 'O+', 'Cumilla', 'Kotwali');
if ($sameStation['match_score'] !== 100 || array_sum($sameStation['match_score_breakdown']) !== 100) {
    throw new RuntimeException('Station score breakdown did not total 100');
}
if ($sameDistrict['match_score'] !== 95 || $unknownLocation['match_score'] !== 85) {
    throw new RuntimeException('Location scoring failed');
}
if (DonorMatchingService::score($base, 'AB+') !== []) {
    throw new RuntimeException('Incompatible donor received a score');
}
echo "PASS: blood compatibility and deterministic score checks\n";
