<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tradelog:sync-accounts')
    ->everyMinute()
    ->withoutOverlapping();