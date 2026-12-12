<?php

declare(strict_types=1);

namespace lib;

function generateRandomCode(): string {
    // O and 0 removed
    $candidateChars = [
        'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X',
        'Y', 'Z', '1', '2', '3', '4', '5', '6', '7', '8', '9'
    ];

    $code = '';
    for ($i = 0; $i < 4; $i += 1) {
        $code .= $candidateChars[random_int(0, count($candidateChars) - 1)];
    }

    return $code;
}
