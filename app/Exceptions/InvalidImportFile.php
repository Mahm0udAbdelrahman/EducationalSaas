<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The uploaded sheet cannot be imported at all, as opposed to a single bad row.
 */
class InvalidImportFile extends RuntimeException {}
