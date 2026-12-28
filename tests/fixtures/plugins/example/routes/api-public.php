<?php

use App\Models\Journal;
use Illuminate\Support\Facades\Route;

Route::get('hello', fn (Journal $journal) => ['journal' => $journal->path]);
