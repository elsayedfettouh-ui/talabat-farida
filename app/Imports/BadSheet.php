<?php

namespace App\Imports;

use RuntimeException;

/** A file that cannot be read as the expected sheet at all: refused before any row is checked. */
class BadSheet extends RuntimeException {}
