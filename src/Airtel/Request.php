<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Artisans\Caching\CacheManager;
use Mlangeni\Machinjiri\Core\Http\HttpRequest;
use Mlangeni\Machinjiri\Services\Airtel\Authentication\Authorize;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

class Request 
{
    private HttpRequest $request;
    private CacheManager $cache;

    public function __construct(private Config $config, ?HttpRequest $httpRequest = null, ?CacheManager $cache = null)
    {
        $this->request = $httpRequest ?? HttpRequest::createFromGlobals();
        $this->cache = $cache ?? resolve(CacheManager::class);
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
        return new self(new Config())->request($url, $method, $data, $headers, $sendJson);
    }

    private function request(string $url, string $method, array $data, array $headers, bool $sendJson = false): Response
    {
        if (empty($this->authorizationHeaders())) throw new AirtelServiceException('Airtel Client not Authenticated');

        $headers = array_merge($this->defaultHeaders(), $this->authorizationHeaders(), $headers);
        $url = $this->config->getApiUrl() . $url;
        try {
            $request = $this->request->api($url, $method, ($sendJson) ? json_encode($data) : $data, $headers);
            return new Response($request);
        } catch (\Throwable $e) {
            throw new AirtelServiceException('Unable to make request: ' . $e->getMessage(), 0, $e);
        }
        
    }

    private function authorizationHeaders(): array
    {
        $headers = [
            'X-Country' => $this->config->getCountry(),
            'X-Currency' => $this->config->getCurrency(),
        ];
        if (isset($_SESSION[Authorize::SESSION_NAME])) {
            $data = $_SESSION[Authorize::SESSION_NAME];
            return array_merge(['Authorization' => 'Bearer ' . $data['access-token']], $headers);
        }

        if (isset($_SESSION[Authorize::SESSION_CACHE_KEY])) {
            $key = $_SESSION[Authorize::SESSION_CACHE_KEY];
            if ($this->cache->has($key)) {
                $data = $this->cache->get($key);
                if ($data !== null) {
                    return array_merge(['Authorization' => 'Bearer ' . $data['access-token']], $headers);
                }
            }
        }

        return [];
    }

}