<?php

namespace App\Orders;

use RuntimeException;

/** A price, the stock or a product changed between the cart check and the order: back to the cart. */
final class CartChanged extends RuntimeException {}
