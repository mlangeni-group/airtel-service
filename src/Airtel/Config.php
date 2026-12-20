<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Container;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

final class Config 
{
    /**
     * config
     *
     * @var const DEVELOPMENT_URL = "https://openapiuat.airtel.mw"; private const PRODUCTION_URL = "https://openapi.airtel.mw"; private array
     */
    private const DEVELOPMENT_URL = "https://openapiuat.airtel.mw";
    /**
     * config
     *
     * @var const PRODUCTION_URL = "https://openapi.airtel.mw"; private array
     */
    private const PRODUCTION_URL = "https://openapi.airtel.mw";

    /**
     * config
     *
     * @var array
     */
    private array $config;

    /**
     * clientId
     * clientSecret
     * granttype
     * country
     * currency
     * privateKey
     *
     * @var string
     */
    private string $clientId, $clientSecret, $grantType, $country, $currency, $privateKey;

    /**
     * pin
     *
     * @var mixed
     */
    private mixed $pin;

    /**
     * autoAuthorise
     *
     * @var bool
     */
    private bool $autoAuthorise = false;

    /**
     * container
     *
     * @var Container
     */
    private Container $container;

    /**
     * __construct
     *
     * @param ?Container $container
     * @return void
     */
    public function __construct(?Container $container = null)
    {
        $this->container = $container ?? app();
        $this->config = $this->container->config('airtel-service') ?? [];
        $this->validate($this->config)->fromConfig();
    }

    /**
     * validate
     *
     * @param array $config
     * @return self
     */
    private function validate(array $config): self
    {
        if (empty($config)) throw new AirtelServiceException("Config for Airtel Service not found");
        if (!isset($config['client']) || empty($config['client'])) {
            throw new AirtelServiceException('Invalid Airtel Client credentials');
        }

        $requiredForAuth = ['client_id', 'client_secret', 'grant_type'];
        foreach ($requiredForAuth as $requirement) {
            if (!isset($config['client'][$requirement]) || empty($config['client'][$requirement])) {
                throw new AirtelServiceException('Invalid Airtel Client credential' . $requirement);
            }
        }
        
        return $this;
    }

    /**
     * getAppEnvironment
     *
     * @return ?string
     */
    private function getAppEnvironment(): ?string
    {
        $this->container->getEnvironment();
    }

    /**
     * setClientCredentials
     *
     * @param array $credentials
     * @return void
     */
    private function setClientCredentials(array $credentials): void
    {
        $this->clientId = $credentials['client_id'];
        $this->clientSecret = $credentials['client_secret'];
        $this->grantType = $credentials['grant_type'] ?? 'client_credentials';
        $this->country = $credentials['country'];
        $this->currency = $credentials['currency'];
        $this->privateKey = $credentials['private_key'];
        $this->pin = $credentials['pin'];
        $this->autoAuthorise = (bool) ($credentials['auto_authorise'] ?? $credentials['auto_authorize'] ?? false);
    }

    /**
     * fromConfig
     *
     * @return void
     */
    private function fromConfig(): void 
    {
        $config = $this->config;
        $this->setClientCredentials($config['client']);
    }

    /**
     * getClientId
     *
     * @return string
     */
    public function getClientId(): string { return $this->clientId; }

    /**
     * getClientSecret
     *
     * @return string
     */
    public function getClientSecret(): string { return $this->clientSecret; }

    /**
     * getGrantType
     *
     * @return string
     */
    public function getGrantType(): string { return $this->grantType; }

    /**
     * getCountry
     *
     * @return string
     */
    public function getCountry(): string { return $this->country; }

    /**
     * getCurrency
     *
     * @return string
     */
    public function getCurrency(): string { return $this->currency; }

    /**
     * getPrivateKey
     *
     * @return string
     */
    public function getPrivateKey(): string { return $this->privateKey; }

    /**
     * getPin
     *
     * @return string
     */
    public function getPin(): string { return $this->pin; }

    /**
     * autoAuthorise
     *
     * @return bool
     */
    public function autoAuthorise(): bool { return $this->autoAuthorise; }

    /**
     * getApiUrl
     *
     * @return string
     */
    public function getApiUrl(): string 
    { 
        $env = $this->container->config('app.env');
        return (($env === 'local' || $env === null)  ? self::DEVELOPMENT_URL : self::PRODUCTION_URL); 
    }

}