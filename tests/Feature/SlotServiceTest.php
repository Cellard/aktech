<?php

namespace Tests\Feature;

use App\Exceptions\SlotOverflowException;
use App\HoldStatus;
use App\Models\Slot;
use App\SlotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlotServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Вставим пару записей так, что у них вместимость
        // будет равна первичному ключу — для нашего удобства.

        $number = 0;
        while ($number < 2) {
            Slot::factory()->create(['capacity' => ++$number]);
        }
    }

    public function test_get_slots()
    {
        $slots = app(SlotService::class)->getSlots();

        // Проверяем структуру ответа
        $this->assertIsArray($slots);
        $this->assertCount(2, $slots);

        $slot = $slots[0];

        // Проверяем структуру элемента
        $this->assertArrayHasKey('slot_id', $slot);
        $this->assertArrayHasKey('capacity', $slot);
        $this->assertArrayHasKey('remaining', $slot);

        $this->assertEquals(1, $slot['capacity']);
        $this->assertEquals(1, $slot['remaining']);
    }

    public function test_hold_create()
    {
        // Возьмем слот с емкостью 1 место и дважды сделаем бронь с одним ключом.
        // Проверим, что на первом вызове нам вернули новую запись.
        // А на последующем вызове запись уже не новая.
        // Но это та же самая запись.

        $uuid = fake()->uuid();
        $slot = Slot::query()->find(1);

        $hold = app(SlotService::class)->createHold($slot, $uuid);
        $this->assertTrue($hold->wasRecentlyCreated);
        $this->assertEquals(1, $slot->engagedHolds()->count());

        $hold_clone = app(SlotService::class)->createHold($slot, $uuid);
        $this->assertFalse($hold_clone->wasRecentlyCreated);
        $this->assertEquals(1, $slot->engagedHolds()->count());

        $this->assertTrue($hold->is($hold_clone));
    }

    public function test_hold_overflow()
    {
        // Возьмем слот с емкостью 1 место и сделаем две брони с разными ключами.
        // Ожидаем ошибку на второй вставке.

        $slot = Slot::query()->find(1);

        app(SlotService::class)->createHold($slot, fake()->uuid());
        $this->assertEquals(1, $slot->engagedHolds()->count());

        $this->expectException(SlotOverflowException::class);
        app(SlotService::class)->createHold($slot, fake()->uuid());
    }

    public function test_hold_overflow_release()
    {
        // Возьмем слот с емкостью 1 место и сделаем одну бронь.
        // Подождем 10 минут и сделаем другую бронь.
        // Попробуем повторить первую бронь, но получим ошибку — место уже занято.

        $slot = Slot::query()->find(1);
        $uuid = fake()->uuid();

        app(SlotService::class)->createHold($slot, $uuid);

        $this->travel(10)->minutes();

        app(SlotService::class)->createHold($slot, fake()->uuid());

        $this->expectException(SlotOverflowException::class);
        app(SlotService::class)->createHold($slot, $uuid);
    }

    public function test_hold_concurrency()
    {
        // Возьмем слот с емкостью 2 места и сделаем две разные брони.
        // Убедимся, что они действительно разные и заняли два места.

        $slot = Slot::query()->find(2);

        $hold1 = app(SlotService::class)->createHold($slot, fake()->uuid());
        $this->assertEquals(1, $slot->engagedHolds()->count());

        $hold2 = app(SlotService::class)->createHold($slot, fake()->uuid());
        $this->assertEquals(2, $slot->engagedHolds()->count());

        $this->assertFalse($hold1->is($hold2));
    }

    public function test_hold_confirm()
    {
        // Возьмем слот с емкостью 1 место и сделаем одну бронь.
        // Подтвердим её и проверим корректность

        $slot = Slot::query()->find(1);

        $hold = app(SlotService::class)->createHold($slot, fake()->uuid());

        $confirmed = app(SlotService::class)->confirmHold($hold);
        $this->assertEquals(1, $slot->engagedHolds()->count());
        $this->assertTrue($confirmed->is($hold));
        $this->assertEquals(HoldStatus::confirmed, $confirmed->status);

        // Сделаем повторное подтверждение
        // Ничего не должно поменяться

        $confirmed = app(SlotService::class)->confirmHold($hold);
        $this->assertEquals(1, $slot->engagedHolds()->count());
        $this->assertTrue($confirmed->is($hold));
        $this->assertEquals(HoldStatus::confirmed, $confirmed->status);
    }

    public function test_hold_confirm_overflow()
    {
        // Возьмем слот с емкостью 1 место и сделаем одну бронь.
        // Подождем 10 минут и сделаем вторую бронь.
        // Попробуем подтвердить первую и получим ошибку — место занято конкурентом.

        $slot = Slot::query()->find(1);

        $hold1 = app(SlotService::class)->createHold($slot, fake()->uuid());

        $this->travel(10)->minutes();

        $hold2 = app(SlotService::class)->createHold($slot, fake()->uuid());

        $this->expectException(SlotOverflowException::class);
        app(SlotService::class)->confirmHold($hold1);
    }

    public function test_hold_cancel()
    {
        // Возьмем слот с емкостью 1 место и сделаем одну бронь.
        // Отменим её и проверим корректность

        $slot = Slot::query()->find(1);

        $hold = app(SlotService::class)->createHold($slot, fake()->uuid());

        $canceled = app(SlotService::class)->cancelHold($hold);
        $this->assertEquals(0, $slot->engagedHolds()->count());
        $this->assertEquals(HoldStatus::cancelled, $canceled->status);
    }
}
