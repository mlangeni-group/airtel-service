<?php

namespace Mlangeni\Machinjiri\Services\Airtel\Authentication;

use Mlangeni\Machinjiri\Core\Artisans\Caching\CacheManager;
use Mlangeni\Machinjiri\Core\Authentication\Session;
use Mlangeni\Machinjiri\Core\Components\UUID\ULID\UlidComponent;
use Mlangeni\Machinjiri\Services\Airtel\Config;
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class Authorize 
{
    private const AUTHORIZATION_URL = '/auth/oauth2/token';
    public const SESSION_NAME = "AirtelServiceAuthentication";
    public const SESSION_CACHE_KEY = "client-auth-key";

    private bool $authorized = false;
    private string $accessToken = '';
    private string $tokenType = '';
    private int $expires = 0;

    private CacheManager $cacheManager;
    private Session $session;

    public function __construct(private Config $config, ?CacheManager $cacheManager = null, bool $toSession = false) 
    {
        $this->cacheManager = $cacheManager ?? resolve(CacheManager::class);
        $this->session = new Session();
        $this->authorize($toSession);
    }

    private function authorize(bool $toSession = false): void
    {
        Request::shouldAuthorise(true);
        
        $response = Request::make(self::AUTHORIZATION_URL, 'POST', [
            'client_id' => $this->config->getClientId(),
            'client_secret' => $this->config->getClientSecret(),
            'grant_type' => $this->config->getGrantType(),
        ], [], true);

        if ($response->getStatusCode() == 200) {
            $this->authorized = true;
            $body = $response->getRaw();

            $this->accessToken = $body['access_token'];
            $this->expires = $body['expires_in'];
            $this->tokenType = $body['token_type'];

            $data = [
                'access-token' => $this->accessToken,
                'token-expires' => $this->expires,
                'grant-type' => $this->tokenType,
            ];

            $this->cache($data);

            if ($toSession) {
                $this->setSession($data);
            }
            return;

        }
        throw new AirtelServiceException("Unable to authorise Client '{$this->config->getClientId()}'. Kindly check the Credentials and try again.");
    }

    public function isAuthorized(): bool { return $this->authorized; }

    public function getAccessToken(): ?string { return $this->accessToken; }

    public function getTokenType(): ?string { return $this->tokenType; }

    public function getTokenExpiry(): ?int { return $this->expires; }

    private function setSession(array $data): void 
    {
        $this->session->regenerateId();
        $this->session->set(self::SESSION_NAME, $data);
        return;
    }

    private function cache(array $data): void 
    {
        $key = UlidComponent::generate();

        if ($this->cacheManager->has($key)) {
            $this->cacheManager->delete($key);
        }
        $this->cacheManager->set($key, json_encode($data), $this->expires);
        $this->session->set(self::SESSION_CACHE_KEY, $key);
        return;
    }
}