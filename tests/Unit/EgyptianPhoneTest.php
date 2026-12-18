<?php

use App\Rules\EgyptianPhone;

it('normalizes mobile numbers as they arrive from people and spreadsheets', function (mixed $input, string $expected): void {
    expect(EgyptianPhone::normalize($input))->toBe($expected);
})->with([
    'already clean' => ['01012345678', '01012345678'],
    'numeric cell lost its leading zero' => [1012345678, '01012345678'],
    'float cell' => [1012345678.0, '01012345678'],
    'arabic digits' => ['٠١٢٣٤٥٦٧٨٩٠', '01234567890'],
    'spaces and dashes' => ['010 1234-5678', '01012345678'],
    'international with plus' => ['+201012345678', '01012345678'],
    'international with zeros' => ['00201012345678', '01012345678'],
    'garbage stays invalid' => ['abc', ''],
]);
