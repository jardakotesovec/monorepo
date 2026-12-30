<?php

use Pkp\Core\Website\Themes;

// Most views are those of a theme, which a request chooses.
app(Themes::class)->applyRootViews();
