<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('polls:auto-status')->everyMinute()->withoutOverlapping();
