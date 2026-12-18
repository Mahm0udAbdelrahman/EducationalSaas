<?php

namespace App\Data;

final readonly class StudentImportResult
{
    /**
     * @param  list<array{row: int, reason: string}>  $failures  Rows that were skipped, numbered as in the sheet.
     */
    public function __construct(
        public int $imported,
        public int $notEnrolled,
        public array $failures,
    ) {}
}
