<?php

namespace App\Auth;

use RuntimeException;

/** The mail server did not take the code; the message is shown as is. */
final class CodeNotSent extends RuntimeException {}
