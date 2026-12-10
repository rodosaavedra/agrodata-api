<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('indices:compute')->everyTenMinutes()->withoutOverlapping();
Schedule::command('roads:compute')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('weather:fetch')->hourly()->withoutOverlapping();
