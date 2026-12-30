<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Models\Context as Journal;

Route::get('hello', fn (Journal $journal) => ['journal' => $journal->path]);
