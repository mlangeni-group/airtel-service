<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Components\UUID\ULID\UlidComponent;

final class Reference
{
    public static function generate(): string 
    {
        return UlidComponent::generate();
    }
}