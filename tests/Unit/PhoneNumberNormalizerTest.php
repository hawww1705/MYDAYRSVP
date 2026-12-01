<?php

use App\Services\PhoneNumberNormalizer;

test('normalizer converts valid indonesian numbers into 628 format', function (mixed $input, string $expected) {
    $normalizer = new PhoneNumberNormalizer;

    expect($normalizer->normalize($input))->toBe($expected);
})->with([
    'local zero prefix' => ['081234567890', '6281234567890'],
    'plus 62 prefix' => ['+6281234567890', '6281234567890'],
    'already 628 prefix' => ['6281234567890', '6281234567890'],
    '0062 international prefix' => ['006281234567890', '6281234567890'],
    'with spaces and dashes' => ['+62 812-3456-7890', '6281234567890'],
    'with dots and parentheses' => ['(+62) 813.9876.5432', '6281398765432'],
    'leading apostrophe from excel' => ["'085612345678", '6285612345678'],
    '10-digit local number' => ['0812345678', '62812345678'],
    '13-digit local number' => ['0812345678901', '62812345678901'],
    'numeric float from excel' => [6281234567890.0, '6281234567890'],
]);

test('normalizer rejects invalid phone numbers', function (mixed $input) {
    $normalizer = new PhoneNumberNormalizer;

    $result = $normalizer->normalizeWithResult($input);

    expect($result['valid'])->toBeFalse()
        ->and($result['normalized'])->toBeNull()
        ->and($result['reason'])->not->toBeEmpty();
})->with([
    'empty string' => [''],
    'null value' => [null],
    'letters inside' => ['0812abc67890'],
    'too short' => ['081234'],
    'too long' => ['08123456789012345'],
    'jakarta landline' => ['0215551234'],
    'invalid 080 prefix' => ['08012345678'],
    'foreign country code' => ['+12025550199'],
    'double 620 prefix' => ['6208123456789'],
    'missing prefix 812' => ['81234567890'],
]);
