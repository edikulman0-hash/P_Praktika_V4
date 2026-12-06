<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('events:close-registrations')->everyMinute();
