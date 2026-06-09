<?php

namespace App;

use App\Exceptions\HoldUnexpectedStatusException;
use App\Exceptions\SlotOverflowException;
use App\Jobs\RebuildSlotsCacheJob;
use App\Models\Hold;
use App\Models\Slot;
use Illuminate\Support\Facades\DB;

class SlotService
{
    public function __construct(
        protected SlotsCache $cache,
        protected IdempotencyService $idempotency
    )
    {
        //
    }

    public function getSlots(): array
    {
        return $this->cache->getList();
    }

    /**
     * @throws SlotOverflowException
     * @throws HoldUnexpectedStatusException
     */
    public function createHold(Slot $slot, string $idempotency_key): Hold
    {
        $previous = $this->idempotency->inspect($slot, $idempotency_key);

        if ($previous instanceof Hold) {

            if ($previous->status !== HoldStatus::held) {
                throw new HoldUnexpectedStatusException();
            }

            $previous->touch();
            $this->idempotency->register($previous, $idempotency_key);

            return $previous;
        }

        DB::beginTransaction();

        $engaged = $slot->engagedHolds()->count();

        if ($slot->capacity <= $engaged) {
            DB::rollBack();
            throw new SlotOverflowException();
        }

        $hold = $slot->holds()->create([
            'status' => HoldStatus::held
        ]);

        $this->idempotency->register($hold, $idempotency_key);

        dispatch(new RebuildSlotsCacheJob());

        DB::commit();

        return $hold;
    }

    /**
     * @throws SlotOverflowException
     * @throws HoldUnexpectedStatusException
     */
    public function confirmHold(Hold $hold): Hold
    {
        if ($hold->status === HoldStatus::cancelled) {
            throw new HoldUnexpectedStatusException();
        }

        DB::beginTransaction();

        $engaged = $hold->slot->engagedHolds()
            ->except($hold)
            ->count();

        if ($hold->slot->capacity <= $engaged) {
            DB::rollBack();
            throw new SlotOverflowException();
        }

        $hold->update(['status' => HoldStatus::confirmed]);

        dispatch(new RebuildSlotsCacheJob());

        DB::commit();

        return $hold;
    }

    public function cancelHold(Hold $hold): Hold
    {
        $hold->update(['status' => HoldStatus::cancelled]);

        dispatch(new RebuildSlotsCacheJob());

        return $hold;
    }
}