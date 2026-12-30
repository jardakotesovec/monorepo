<?php

namespace Pkp\Core\Dois;

use RuntimeException;

/** The agency does not accept a deposit as it is. The message is for the managers. Somebody has to correct something first. */
final class DepositRefused extends RuntimeException {}
