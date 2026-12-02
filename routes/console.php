<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sensors:check-offline')->everyMinute();
