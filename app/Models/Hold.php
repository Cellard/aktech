<?php

namespace App\Models;

use App\Builders\HoldBuilder;
use App\HoldStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\HasBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property null|Carbon $created_at
 * @property null|Carbon $updated_at
 *
 * @property HoldStatus $status
 *
 * @property-read Slot $slot
 */
#[UseEloquentBuilder(HoldBuilder::class)]
#[Fillable('status')]
class Hold extends Model
{
    /** @use HasBuilder<HoldBuilder> */
    use HasBuilder;

    protected function casts(): array
    {
        return [
            'status' => HoldStatus::class,
        ];
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(Slot::class);
    }
}
