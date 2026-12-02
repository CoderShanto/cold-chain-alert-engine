<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:simulate-sensor-readings')]
#[Description('Command description')]
class SimulateSensorReadings extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
    }
}
