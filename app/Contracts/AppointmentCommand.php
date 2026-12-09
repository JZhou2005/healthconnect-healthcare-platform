<?php

namespace App\Contracts;

interface AppointmentCommand
{
    public function execute(): void;
}
