<?php
declare(strict_types=1);

function compute_priority_score(
    string $requesterRole,
    string $purposeTag,
    string $submittedAt
): int {
    $score = 0;

    $requesterRole = strtolower(trim($requesterRole));
    $purposeTag    = strtolower(trim($purposeTag));


    if ($requesterRole === 'supervisor') $score += 40;
    if ($requesterRole === 'student') $score += 20;
    if ($purposeTag === 'urgent') $score += 20;

    $t = strtotime($submittedAt);
    if ($t !== false) {
        $ageMinutes = (int) floor((time() - $t) / 60);
        $agePoints  = (int) floor($ageMinutes / 30);
        $score += max(0, min(20, $agePoints));
    }

    return min(100, $score);
}
