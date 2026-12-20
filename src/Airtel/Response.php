<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Http\HttpResponse;

class Response {

    /**
     * __construct
     *
     * @param HttpResponse $httpResponse
     * @return void
     */
    public function __construct(private HttpResponse $httpResponse) {}

    /**
     * getRaw
     *
     * @return array
     */
    public function getRaw(): array 
    {
        return (array) $this->httpResponse->getBody();
    }

    /**
     * getStatusCode
     *
     * @return int
     */
    public function getStatusCode(): int 
    {
        return (int) $this->httpResponse->getStatusCode();
    }

    /**
     * getHeaders
     *
     * @return array
     */
    public function getHeaders(): array 
    {
        return (array) $this->httpResponse->getHeaders();
    }


}