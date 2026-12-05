<?php

namespace App\Auth;

enum CodeResult
{
    /** The code is right and is now used. */
    case Ok;

    /** Wrong code; the buyer may try again. */
    case Wrong;

    /** No usable code: expired, used, or 5 wrong tries. A new code is needed. */
    case Renew;
}
