<?php

namespace App;

use App\Models\Slot;

class SlotsCache
{
    public function getList(): array
    {
        return cache()->rememberForever('list',
            fn() => $this->getRawData()
        );
    }

    public function rebuildCache(): bool
    {
        return cache()->put('list', $this->getRawData());
    }

    protected function getRawData(): array
    {
        return Slot::query()
            ->get()
            ->map(fn(Slot $slot) => [
                'slot_id' => $slot->id,
                'capacity' => $slot->capacity,
                'remaining' => $slot->capacity - $slot->engagedHolds()->count(),
            ])
            ->toArray();
    }
}