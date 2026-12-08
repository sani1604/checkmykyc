<?php

namespace App\Services\Routing;

use App\Models\ApiService;
use App\Models\ProviderApiMapping;
use App\Models\RoutingConfig;
use Illuminate\Support\Collection;

/**
 * Routing engine (PRD §5): picks the ordered provider chain for a service
 * according to its routing mode, honouring auto-failover and max_retries.
 * Failover only ever proceeds on TECHNICAL failures — the gateway never
 * switches provider after a business rejection (PRD §4).
 */
class Router
{
    /**
     * @return Collection<int, ProviderApiMapping> eligible attempts, primary first
     */
    public function chain(ApiService $service): Collection
    {
        $config = RoutingConfig::where('api_service_id', $service->id)->first();

        $chain = ProviderApiMapping::query()
            ->with(['provider', 'endpoint'])
            ->where('api_service_id', $service->id)
            ->where('status', 'active')
            ->whereHas('provider', fn ($q) => $q->where('status', 'active'))
            ->whereHas('endpoint', fn ($q) => $q->where('status', 'active'))
            ->get();

        $mode = $config?->mode ?? 'priority';

        $chain = match ($mode) {
            'cost_based' => $chain->sortBy([['cost_per_call', 'asc'], ['priority', 'asc']])->values(),
            'weighted' => $this->weightedOrder($chain),
            default => $chain->sortBy([['priority', 'asc'], ['id', 'asc']])->values(),
        };

        // Manual / primary selection puts the chosen mapping first regardless of priority.
        if (in_array($mode, ['manual', 'primary'], true) && $config !== null) {
            $leadId = $mode === 'manual' ? $config->manual_mapping_id : $config->primary_mapping_id;
            if ($leadId) {
                $lead = $chain->firstWhere('id', $leadId);
                if ($lead !== null) {
                    $chain = $chain->reject(fn ($m) => $m->id === $leadId)->prepend($lead)->values();
                }
            }
        }

        $attempts = ($config?->auto_failover ?? true)
            ? min($chain->count(), max(1, (int) ($config?->max_retries ?? 2)) + 1)
            : min($chain->count(), 1);

        return $chain->take($attempts)->values();
    }

    /**
     * Weighted draw without replacement: each mapping is picked with
     * probability proportional to its weight until the chain is exhausted.
     *
     * @return Collection<int, ProviderApiMapping>
     */
    private function weightedOrder(Collection $chain): Collection
    {
        $pool = $chain->values();
        $ordered = collect();

        while ($pool->isNotEmpty()) {
            $total = (int) $pool->sum(fn ($m) => max(1, (int) $m->weight));
            $roll = random_int(1, max(1, $total));
            $accumulator = 0;
            foreach ($pool as $index => $mapping) {
                $accumulator += max(1, (int) $mapping->weight);
                if ($roll <= $accumulator) {
                    $ordered->push($mapping);
                    $pool->forget($index);
                    break;
                }
            }
        }

        return $ordered->values();
    }
}
