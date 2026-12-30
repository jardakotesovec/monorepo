<?php

use Illuminate\Support\Facades\Schedule;
use Pkp\Core\Models\OpenPayment;

/* For applications that take payments. Included by their routes/console.php. */

// Requests that expired and that nobody paid.
Schedule::command('model:prune', ['--model' => [OpenPayment::class]])->daily()->withoutOverlapping();
