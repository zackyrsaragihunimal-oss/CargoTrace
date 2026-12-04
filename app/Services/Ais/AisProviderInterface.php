<?php

namespace App\Services\Ais;

use App\Models\Vessel;
use App\Models\Voyage;

interface AisProviderInterface
{
    public function providerName(): string;

    /**
     * Fetch the latest vessel telemetry payload, or null if unavailable.
     *
     * @return array<string, mixed>|null
     */
    public function fetchPosition(Vessel $vessel, ?Voyage $activeVoyage = null): ?array;
}
