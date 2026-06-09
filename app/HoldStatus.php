<?php

namespace App;

enum HoldStatus: string
{
    case held = 'held';
    case confirmed = 'confirmed';
    case cancelled = 'cancelled';
}
