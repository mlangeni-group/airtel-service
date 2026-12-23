<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Artisans\Caching\CacheManager;
use Mlangeni\Machinjiri\Core\Artisans\Events\EventListener;
use Mlangeni\Machinjiri\Core\Artisans\Logging\Logger;
use Mlangeni\Machinjiri\Core\Http\HttpRequest;
use Mlangeni\Machinjiri\Services\Airtel\Authentication\Authorize;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

/**
 * Request
 */
class Request 
{
    /**
     * request
     *
     * @var HttpRequest
     */
    private HttpRequest $request;
    /**
     * cache
     *
     * @var CacheManager
     */
    private CacheManager $cache;
    /**
     * logger
     *
     * @var Logger
     */
    private Logger $logger;

    /**
     * event
     *
     * @var EventListener
     */
    private EventListener $event;

    /**
     * @var const REQUEST_EVENT_ID = 56001412; private static bool
     */
    private const REQUEST_EVENT_ID = 56001412;

    /**
     * shouldAuthorise
     *
     * @var bool
     */
    private static bool $shouldAuthorise = false;

    /**
     * __construct
     *
     * @param Config $config
     * @param ?HttpRequest $httpRequest
     * @param ?CacheManager $cache
     * @param ?Logger $logger
     * @param ?EventListener $event
     * @return void
     */
    public function __construct(private Config $config, ?HttpRequest $httpRequest = null, ?CacheManager $cache = null, ?Logger $logger = null, ?EventListener $event = null)
    {
        $this->request = $httpRequest ?? HttpRequest::createFromGlobals();
        $this->cache = $cache ?? resolve(CacheManager::class);
        $this->logger = $logger ?? resolve(Logger::class);
        $this->event = $event ?? resolve(EventListener::class);
    }

    /**
     * defaultHeaders
     *
     * @return array
     */
    private function defaultHeaders(): array 
    {
        return [
            'Content-Type' => 'application/json',
            'Accept' => '*/*'
        ];
    }

    /**
     * make
     *
     * @param string $url
     * @param string $method
     * @param array $data
     * @param array $headers
     * @param bool $sendJson
     * @return Response
     */
    public static function make(string $url, string $method, array $data, array $headers, bool $sendJson = false): Response
    {
        return new self(new Config())->request($url, $method, $data, $headers, $sendJson);
    }

    /**
     * request
     *
     * @param string $url
     * @param string $method
     * @param array $data
     * @param array $headers
     * @param bool $sendJson
     * @return Response
     */
    private function request(string $url, string $method, array $data, array $headers, bool $sendJson = false): Response
    {
        if (!self::$shouldAuthorise && empty($this->authorizationHeaders())) {
            throw new AirtelServiceException('Airtel Client not Authenticated. Call AirtelService::authorise() first.');
        }

        $headers = array_merge($this->defaultHeaders(), $this->authorizationHeaders(), $headers);
        $url = $this->config->getApiUrl() . $url;
        $payload = ['url' => $url, 'data' => $data, 'headers' => $headers];

        try {
            $this->event->trigger('airtel.service.request.success', $payload, false, self::REQUEST_EVENT_ID);
            $request = $this->request->api($url, $method, ($sendJson) ? json_encode($data) : $data, $headers);
            $this->logger->info('Airtel Service Request Success.', $payload);
            return new Response($request);
        } catch (\Throwable $e) {
            $this->event->trigger('airtel.service.request.fail', $payload, false, self::REQUEST_EVENT_ID);
            $this->logger->error('Airtel Service Request Failed.', [
                'error' => $e->getMessage(),
                'payload' => $payload
            ]);
            throw new AirtelServiceException('Unable to complete request: ' . $e->getMessage(), 20051998, $e, $payload);
        }
        
    }

    /**
     * authorizationHeaders
     *
     * @return array
     */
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

    /**
     * shouldAuthorise
     *
     * @param bool $shouldAuthorise
     * @return void
     */
    public static function shouldAuthorise(bool $shouldAuthorise = false): void
    {
        self::$shouldAuthorise = $shouldAuthorise;
    }

}