<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Artisans\Events\EventListener;
use Mlangeni\Machinjiri\Core\Artisans\Logging\Logger;
use Mlangeni\Machinjiri\Core\Container;
use Mlangeni\Machinjiri\Core\Http\HttpResponse;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use ReflectionClass;

class Response 
{
    private HttpResponse $httpResponse;
    private EventListener $event;
    private Logger $logger;
    private Container $container;

    /**
     * __construct
     *
     * @param HttpResponse $httpResponse
     * @return void
     */
    public function __construct(HttpResponse $httpResponse, ?Container $container = null, ?EventListener $event = null, ?Logger $logger = null) 
    {
        $this->httpResponse = $httpResponse;
        $this->container    = $container ?? $this->resolveContainer();
        $this->event        = $event ?? $this->container->resolve(EventListener::class);
        $this->logger       = $logger ?? $this->container->resolve(Logger::class);
    }

    private function resolveContainer(): ?Container
    {
        if (Container::instancePresent()) {
            return Container::getInstance();
        }

        if (function_exists('app')) {
            return app();
        }

        throw new AirtelServiceException('Unable to resolve Machinjiri Container');
    }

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

    public function handleSuccess(object $service): array 
    {
        $service        =   $this->resolveServiceName($service);
        $payload =  [
            'service'   =>  $service,
            'data'      =>  $this->httpResponse->getBody(),
            'headers'   =>  $this->httpResponse->getHeaders(),
            'code'      =>  $this->httpResponse->getStatusCode(),
            'text'      =>  $this->httpResponse->getStatusTexts()
        ];
        $this->event->trigger('request.airtel.success', $payload);
        $this->logger->info('Request was completed successfully', $payload);
        return $payload;
    }

    public function handleFailure(object $Service): void 
    {
        $service        =   $this->resolveServiceName($service);
        $payload =  [
            'service'   =>  $service,
            'data'      =>  $this->httpResponse->getBody(),
            'headers'   =>  $this->httpResponse->getHeaders(),
            'code'      =>  $this->httpResponse->getStatusCode(),
            'text'      =>  $this->httpResponse->getStatusTexts()
        ];
        $this->event->trigger('request.airtel.fail', $payload);
        $this->logger->error('Request failed', $payload);
        
        throw new AirtelServiceException("Request for {$service} could not be completed due to: ", 20051997, null, $payload);
    }

    private function resolveServiceName(object $service): string 
    {
        return (new ReflectionClass($service))->getShortName();
    }

}