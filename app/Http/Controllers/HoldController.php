<?php

namespace App\Http\Controllers;

use App\Exceptions\HoldUnexpectedStatusException;
use App\Exceptions\SlotOverflowException;
use App\Models\Hold;
use App\Models\Slot;
use App\SlotService;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class HoldController extends Controller
{
    public function __construct(protected SlotService $service)
    {
        //
    }

    public function store(Slot $slot, Request $request)
    {
        validator(
            ['Idempotency-Key' => $request->header('Idempotency-Key')],
            ['Idempotency-Key' => 'required|uuid']
        )->validate();

        try {
            $hold = $this->service->createHold($slot, $request->header('Idempotency-Key'));

            return response()->json(
                $hold->withoutRelations()->toArray(),
                $hold->wasRecentlyCreated ? 201 : 200
            );

        } catch (HoldUnexpectedStatusException) {
            throw new NotFoundHttpException();
        } catch (SlotOverflowException) {
            throw new ConflictHttpException();
        }
    }

    public function confirm(Hold $hold)
    {
        try {
            $hold = $this->service->confirmHold($hold);

            return response()->json($hold->withoutRelations()->toArray());

        } catch (HoldUnexpectedStatusException $e) {
            throw new NotFoundHttpException();
        } catch (SlotOverflowException $e) {
            throw new ConflictHttpException();
        }
    }

    public function cancel(Hold $hold)
    {
        $this->service->cancelHold($hold);

        return response(null, 204);
    }
}
