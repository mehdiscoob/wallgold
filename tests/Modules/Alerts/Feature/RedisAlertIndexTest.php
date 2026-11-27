<?php

namespace Tests\Modules\Alerts\Feature;

use App\Modules\Alerts\Contracts\AlertIndex;
use App\Modules\Alerts\Indexes\RedisAlertIndex;
use App\Modules\Alerts\Models\Alert;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Throwable;

final class RedisAlertIndexTest extends AlertIndexTestCase
{
    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        $this->key = 'alerts-test:'.Str::random(8);

        try {
            Redis::connection()->ping();
        } catch (Throwable $e) {
            $this->markTestSkipped('Redis is not available: '.$e->getMessage());
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->key)) {
            try {
                Redis::connection()->del("{$this->key}:above", "{$this->key}:below");
            } catch (Throwable) {
            }
        }

        parent::tearDown();
    }

    protected function index(): AlertIndex
    {
        return new RedisAlertIndex($this->app->make('redis'), 'default', $this->key);
    }

    public function test_rebuild_restores_the_index_from_the_database(): void
    {
        $alert = Alert::factory()->create([
            'target_price' => '4000',
            'direction' => 'above',
        ]);

        $this->assertTrue($this->index()->claim('4500', 100)->isEmpty());

        $this->index()->rebuild();

        $this->assertSame([$alert->id], $this->index()->claim('4500', 100)->modelKeys());
    }

    public function test_ids_missing_from_the_database_are_skipped(): void
    {
        $orphan = $this->alert('4000', 'above');
        $orphan->delete();

        $alert = $this->alert('4100', 'above');

        $this->assertSame([$alert->id], $this->index()->claim('4500', 1)->modelKeys());
    }
}
