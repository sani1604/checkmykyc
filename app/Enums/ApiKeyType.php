<?php

namespace App\Enums;

enum ApiKeyType: string
{
    case Test = 'test';
    case Live = 'live';
}
