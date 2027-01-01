<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('passport:purge')->daily();
Schedule::command('interviews:thank')->hourly()->withoutOverlapping();
