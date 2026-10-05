<?php

namespace Tests\Feature;

use App\Services\MlPredictionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use ReflectionMethod;
use Tests\TestCase;

/**
 * A failed /models/status call must never be cached: a brief ML outage
 * should not leave every early model NOT_READY for the next 5 minutes.
 */
class MlStatusCacheTest extends TestCase
{
    private function isReady(string $model): bool
    {
        $method = new ReflectionMethod(MlPredictionService::class, 'isEarlyModelReady');
        $method->setAccessible(true);

        return $method->invoke(new MlPredictionService(), $model);
    }

    public function test_failed_status_check_is_not_cached_and_recovers(): void
    {
        Cache::flush();

        Http::fake([
            '*/models/status' => Http::sequence()
                ->push('', 503)
                ->push(['rf2_early' => ['status' => 'READY']], 200),
        ]);

        $this->assertFalse($this->isReady('rf2_early'));
        $this->assertNull(Cache::get('ml_models_status'));

        $this->assertTrue($this->isReady('rf2_early'));
        $this->assertNotNull(Cache::get('ml_models_status'));
    }

    public function test_not_ready_model_stays_not_ready(): void
    {
        Cache::flush();

        Http::fake([
            '*/models/status' => Http::response(['rf2_early' => ['status' => 'NOT_READY', 'loaded' => false]], 200),
        ]);

        $this->assertFalse($this->isReady('rf2_early'));
    }
}
