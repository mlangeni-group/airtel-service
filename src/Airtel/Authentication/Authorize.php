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
    /**
     * authorized
     *
     * @var const AUTHORIZATION_URL = '/auth/oauth2/token'; public const SESSION_NAME = "AirtelServiceAuthentication"; public const SESSION_CACHE_KEY = "client-auth-key"; private bool
     */
    private const AUTHORIZATION_URL = '/auth/oauth2/token';
    /**
     * authorized
     *
     * @var const SESSION_NAME = "AirtelServiceAuthentication"; public const SESSION_CACHE_KEY = "client-auth-key"; private bool
     */
    public const SESSION_NAME = "AirtelServiceAuthentication";
    /**
     * authorized
     *
     * @var const SESSION_CACHE_KEY = "client-auth-key"; private bool
     */
    public const SESSION_CACHE_KEY = "client-auth-key";

    /**
     * authorized
     *
     * @var bool
     */
    private bool $authorized = false;
    private string $accessToken = '';
    private string $tokenType = '';
    private int $expires = 0;

    private CacheManager $cacheManager;
    /**
     * session
     *
     * @var Session
     */
    private Session $session;

    /**
     * __construct
     *
     * @param Config $config
     * @param ?CacheManager $cacheManager
     * @param bool $toSession
     * @return void
     */
    public function __construct(private Config $config, ?CacheManager $cacheManager = null, bool $toSession = false) 
    {
        $this->cacheManager = $cacheManager ?? resolve(CacheManager::class);
        $this->session = new Session();
        $this->authorize($toSession);
    }

    /**
     * authorize
     *
     * @param bool $toSession
     * @return void
     */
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

    /**
     * isAuthorized
     *
     * @return bool
     */
    public function isAuthorized(): bool { return $this->authorized; }

    /**
     * getAccessToken
     *
     * @return ?string
     */
    public function getAccessToken(): ?string { return $this->accessToken; }

    /**
     * getTokenType
     *
     * @return ?string
     */
    public function getTokenType(): ?string { return $this->tokenType; }

    /**
     * getTokenExpiry
     *
     * @return ?int
     */
    public function getTokenExpiry(): ?int { return $this->expires; }

    /**
     * setSession
     *
     * @param array $data
     * @return void
     */
    private function setSession(array $data): void 
    {
        $this->session->regenerateId();
        $this->session->set(self::SESSION_NAME, $data);
        return;
    }

    /**
     * cache
     *
     * @param array $data
     * @return void
     */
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