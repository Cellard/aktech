<?php

namespace App;

use App\Models\Hold;
use App\Models\Slot;

class IdempotencyService
{
    public function register(Hold $hold, string $idempotency_key): bool
    {
        $key = $hold->slot->id . $idempotency_key;

        return cache()->put($key, $hold->id, now()->addSeconds(config('services.slot.timeout')));
    }

    public function inspect(Slot $slot, string $idempotency_key): ?Hold
    {
        $key = $slot->id . $idempotency_key;

        $cached = cache()->get($key);

        if (is_scalar($cached)) {
            // Здесь мы злонамеренно обращаемся к базе данных,
            // чтобы перепроверить значение, полученное из кеша.
            return $slot->holds()->find($cached);
        };

        return null;
    }
}