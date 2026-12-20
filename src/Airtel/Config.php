<?php

namespace Mlangeni\Machinjiri\Services\Airtel;

use Mlangeni\Machinjiri\Core\Container;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

final class Config 
{
    private const DEVELOPMENT_URL = "https://openapiuat.airtel.mw";
    private const PRODUCTION_URL = "https://openapi.airtel.mw";

    private array $config;

    private string $clientId, $clientSecret, $grantType, $country, $currency, $privateKey;

    private mixed $pin;

    private bool $autoAuthorise = false;

    private Container $container;

    public function __construct(?Container $container = null)
    {
        $this->container = $container ?? app();
        $this->config = $this->container->config('airtel-service') ?? [];
        $this->validate($this->config)->fromConfig();
    }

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

    private function getAppEnvironment(): ?string
    {
        $this->container->getEnvironment();
    }

    private function setClientCredentials(array $credentials): void
    {
        $this->clientId = $credentials['client_id'];
        $this->clientSecret = $credentials['client_secret'];
        $this->grantType = $credentials['grant_type'] ?? 'client_credentials';
        $this->country = $credentials['country'];
        $this->currency = $credentials['currency'];
        $this->privateKey = $credentials['private_key'];
        $this->pin = $credentials['pin'];
        $this->autoAuthorise = (bool) $credentials['auto_authorise'] ?? $credentials['auto_authorize'] ?? false;
    }

    private function fromConfig(): void 
    {
        $config = $this->config;
        $this->setClientCredentials($config['client']);
    }

    public function getClientId(): string { return $this->clientId; }

    public function getClientSecret(): string { return $this->clientSecret; }

    public function getGrantType(): string { return $this->grantType; }

    public function getCountry(): string { return $this->country; }

    public function getCurrency(): string { return $this->currency; }

    public function getPrivateKey(): string { return $this->privateKey; }

    public function getPin(): string { return $this->pin; }

    public function autoAuthorise(): bool { return $this->autoAuthorise; }

    public function getApiUrl(): string 
    { 
        $env = $this->container->config('app.env');
        return (($env === 'local' || $env === null)  ? self::DEVELOPMENT_URL : self::PRODUCTION_URL); 
    }

}