<?php

namespace App\Policies;

/** The keys of the blocks are only looked for in the journal of the address, so one ability is enough. */
final class CustomBlockPolicy extends WebsitePolicy {}
