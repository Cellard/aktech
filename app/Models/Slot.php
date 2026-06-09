<?php

namespace App\Models;

use App\Builders\HoldBuilder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property null|Carbon $created_at
 * @property null|Carbon $updated_at
 * @property int $capacity Вместимость.
 */
class Slot extends Model
{
    /** @use HasFactory<\Database\Factories\SlotFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
        ];
    }

    /**
     * Все брони на слоте.
     */
    public function holds(): HasMany|HoldBuilder
    {
        return $this->hasMany(Hold::class);
    }

    /**
     * Действительные брони на слоте.
     */
    public function engagedHolds(): HasMany|HoldBuilder
    {
        return $this->holds()->whereEngaged();
    }
}
