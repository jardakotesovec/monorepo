<?php

namespace Pkp\Core\Plugins;

use RuntimeException;

/** A plugin cannot be installed or removed. Nothing has changed, and the message is for whoever runs the server. */
final class PluginRefused extends RuntimeException {}
