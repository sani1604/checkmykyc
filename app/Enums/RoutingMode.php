<?php

namespace App\Enums;

enum RoutingMode: string
{
    case Priority = 'priority';
    case Manual = 'manual';
    case Weighted = 'weighted';
    case CostBased = 'cost_based';
    case Failover = 'failover';
}
