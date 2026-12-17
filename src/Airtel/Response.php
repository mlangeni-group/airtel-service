<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Http\HttpResponse;

class Response {

    public function __construct(private HttpResponse $httpResponse)
    {
        
    }

    public function getRaw(): array 
    {
        return (array) $this->httpResponse->getBody();
    }

    public function getStatusCode(): int 
    {
        return (int) $this->httpResponse->getStatusCode();
    }

    public function getHeaders(): array 
    {
        return (array) $this->httpResponse->getHeaders();
    }


}