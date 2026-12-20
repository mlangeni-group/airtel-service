<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Components\UUID\ULID\UlidComponent;

/**
 * Reference
 */
final class Reference
{
    /**
     * generate
     *
     * @return string
     */
    public static function generate(): string 
    {
        return UlidComponent::generate();
    }
}