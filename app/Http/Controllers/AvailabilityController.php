<?php

namespace App\Http\Controllers;

use App\SlotService;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function __invoke(SlotService $service)
    {
        return $service->getSlots();
    }
}
