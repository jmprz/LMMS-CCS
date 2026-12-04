<?php

// Separate software simulation only; never changes frozen feature/target settings.
return [
    'password' => env('LMMS_SIMULATION_PASSWORD'),'enabled' => env('LMMS_SIMULATION_ENABLED', false)];
