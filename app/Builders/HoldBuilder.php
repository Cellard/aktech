<?php

namespace App\Builders;

use App\HoldStatus;
use App\Models\Hold;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<Hold>
 */
class HoldBuilder extends Builder
{
    /**
     * Блокирующие (действительные) брони.
     */
    public function whereEngaged(): static
    {
        return $this->where(fn(self $builder) => $builder
            ->where('status', HoldStatus::confirmed)
            ->orWhere(fn(self $builder) => $builder
                ->where('status', HoldStatus::held)
                ->where('updated_at', '>=',
                    now()->subSeconds(config('services.slot.timeout'))
                )
            )
        );
    }
}