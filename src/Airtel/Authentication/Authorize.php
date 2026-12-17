<?php

namespace Mlangeni\Machinjiri\Services\Airtel\Authentication;

use Mlangeni\Machinjiri\Services\Airtel\Config;
use Mlangeni\Machinjiri\Services\Airtel\Request;

class Authorize 
{
    private const AUTHORIZATION_URL = '/auth/oauth2/token';

    private bool $authorized = false;
    private string $accessToken = '';
    private string $tokenType = '';
    private int $expires = 0;

    public function __construct(private Config $config, bool $toSession = false) 
    {
        $this->authorize($toSession);
    }

    private function authorize(bool $toSession = false): void
    {
        $url = $this->config->getApiUrl() . self::AUTHORIZATION_URL;
        $response = Request::make($url, 'POST', [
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

            if ($toSession) {
                $this->setSession();
            }

        }
    }

    public function isAuthorized(): bool { return $this->authorized; }

    public function getAccessToken(): ?string { return $this->accessToken; }

    public function getTokenType(): ?string { return $this->tokenType; }

    public function getTokenExpiry(): ?int { return $this->expires; }

    private function setSession(): void 
    {}
}