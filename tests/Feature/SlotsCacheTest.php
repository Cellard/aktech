<?php

namespace Tests\Feature;

use App\Models\Slot;
use App\SlotsCache;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SlotsCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Slot::factory()->create();
        Slot::factory()->create();
        Slot::factory()->create();
    }

    public function test_read()
    {
        $service = app(SlotsCache::class);

        // При первом вызове промах мимо кеша и его запись.
        Event::fake([CacheMissed::class, CacheHit::class, KeyWritten::class]);
        $before = $service->getList();
        Event::assertDispatched(CacheMissed::class);
        Event::assertDispatched(KeyWritten::class);
        Event::assertNotDispatched(CacheHit::class);

        // При повторном вызове попадание в кеш.
        Event::fake([CacheMissed::class, CacheHit::class, KeyWritten::class]);
        $after = $service->getList();
        Event::assertNotDispatched(CacheMissed::class);
        Event::assertNotDispatched(KeyWritten::class);
        Event::assertDispatched(CacheHit::class);

        // Ответы идентичны
        $this->assertEquals($before, $after);
    }

    public function test_rebuild()
    {
        $service = app(SlotsCache::class);

        // Кеш инициализирован
        $before = $service->getList();

        // Вставляем новую запись и перестраиваем кеш принудительно
        Slot::factory()->create();
        $service->rebuildCache();

        // Видим, что чтение произошло из кеша
        Event::fake([CacheMissed::class, CacheHit::class, KeyWritten::class]);
        $after = $service->getList();
        Event::assertNotDispatched(CacheMissed::class);
        Event::assertNotDispatched(KeyWritten::class);
        Event::assertDispatched(CacheHit::class);

        // Видим, что вернулось на одну запись больше
        $this->assertEquals(count($before), count($after) - 1);
    }
}
