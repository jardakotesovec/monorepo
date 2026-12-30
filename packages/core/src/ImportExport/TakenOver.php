<?php

namespace Pkp\Core\ImportExport;

use RuntimeException;

/** Another worker does the same run, so what this one did must not count. */
final class TakenOver extends RuntimeException {}
