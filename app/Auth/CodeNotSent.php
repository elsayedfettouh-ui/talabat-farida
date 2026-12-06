<?php

namespace App\Auth;

use RuntimeException;

/** The SMS provider did not take the sign-in code; the message is shown as is. */
final class CodeNotSent extends RuntimeException {}
