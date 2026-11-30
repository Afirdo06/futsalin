<?php

use Illuminate\Support\Facades\Schedule;

// Lepas jadwal dari booking yang tidak dibayar dalam batas waktunya.
Schedule::command('bookings:expire')->everyMinute();
