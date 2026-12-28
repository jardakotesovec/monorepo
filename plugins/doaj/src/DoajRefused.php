<?php

namespace Doaj;

use RuntimeException;

/** DOAJ does not want it like this. To try again would not help. The message is for managers. */
final class DoajRefused extends RuntimeException {}
