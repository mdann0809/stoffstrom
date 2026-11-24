<?php

namespace App\Exceptions;

use RuntimeException;

/** Der Container ist inzwischen schon belegt (z. B. zwei gleichzeitige Klicks). */
class ContainerOccupiedException extends RuntimeException {}
