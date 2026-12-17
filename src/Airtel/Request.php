<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Http\HttpRequest;

class Request 
{
    private HttpRequest $request;

    public function __construct(?HttpRequest $httpRequest = null)
    {
        $this->request = $httpRequest ?? HttpRequest::createFromGlobals();
    }

    private function defaultHeaders(): array 
    {
        return [
            'Content-Type' => 'application/json',
            'Accept' => '*/*'
        ];
    }

    public static function make(string $url, string $method, array $data, array $headers, bool $sendJson = false): Response
    {
        return new self()->request($url, $method, $data, $headers, $sendJson);
    }

    private function request(string $url, string $method, array $data, array $headers, bool $sendJson = false): Response
    {
        $headers = array_merge($this->defaultHeaders(), $headers);
        return new Response($this->request->api($url, $method, ($sendJson) ? json_encode($data) : $data, $headers));
    }

}