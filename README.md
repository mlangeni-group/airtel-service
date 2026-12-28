# Machinjiri Airtel Service

A proprietary PHP library for integrating Airtel Money and related Airtel services into applications built with the Machinjiri Framework. The library provides authentication (OAuth2), collections (USSD push), disbursements, cash-in/cash-out, remittance, transaction summary, KYC inquiries, notifications, and transaction signing/encryption.

[![PHP ^8.4](https://img.shields.io/badge/PHP-%5E8.4-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Composer](https://img.shields.io/badge/Composer-2.0%2B-885630?logo=composer&logoColor=white)](https://getcomposer.org/)
[![License](https://img.shields.io/badge/license-proprietary-lightgrey)](LICENSE)
[![Airtel](https://img.shields.io/badge/Airtel-Africa-red)](LICENSE)

---

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Quick Start](#quick-start)
- [Authentication](#authentication)
- [MSISDN Normalization & Validation](#msisdn-normalization--validation)
- [Airtel Money Collections](#airtel-money-collections)
- [Merchant Collections](#merchant-collections)
- [Airtel Money Disbursements](#airtel-money-disbursements)
- [Airtel Money IOP Disbursements](#airtel-money-iop-disbursements)
- [Bank to Wallet](#bank-to-wallet)
- [Overdraft Loans](#overdraft-loans)
- [Loan Lifecycle Manager](#loan-lifecycle-manager)
- [Cash-In / Cash-Out](#cash-in--cash-out)
- [Remittance](#remittance)
- [Transaction Summary](#transaction-summary)
- [KYC Inquiry](#kyc-inquiry)
- [Notifications](#notifications)
- [Encryption & Signing](#encryption--signing)
- [Error Handling](#error-handling)
- [Testing](#testing)
- [License](#license)
- [Authors](#authors)

---

## Requirements

- **PHP** `^8.4`
- **phpseclib/phpseclib** `^3.0`
- Machinjiri Framework core packages (`Container`, `CacheManager`, `HttpRequest`, `HttpResponse`, `Session`, `UlidComponent`, `EventListener`, `Logger`, `MachinjiriException`)

## Installation

Install the package using composer:

```bash
composer require machinjiri/airtel-service
```

---

## Configuration

The library reads configuration from the Machinjiri container under the `airtel-service` key.

php
```php
return [
    'client' => [
        'client_id'     => 'YOUR_CLIENT_ID',
        'client_secret' => 'YOUR_CLIENT_SECRET',
        'grant_type'    => 'client_credentials',
        'country'       => 'MW',
        'currency'      => 'MWK',
        'private_key'   => 'YOUR_PRIVATE_KEY',
        'pin'           => 'YOUR_AIRTEL_MONEY_PIN',
        'auto_authorise' => true,
    ],
];
```
yaml
```yaml
client:
    client_id: YOUR_CLIENT_ID_HERE
    client_secret: YOUR_CLIENT_SECRET_HERE
    grant_type: client_credentials
    country: MW
    currency: MWK
    private_key: YOUR_PRIVATE_KEY_HERE
    pin: YOUR_AIRTEL_MONEY_PIN_HERE
    auto_authorise: true
```

> Register your application at [Airtel Africa](https://developers.airtel.africa/) to get your `client_id` and `client_secret`

> Register your application at [Airtel Africa](https://developers.airtel.africa/) to get your `client_id` and `client_secret`

| Key | Required | Description |
|-----|----------|-------------|
| `client_id` | Yes | OAuth2 client ID issued by Airtel |
| `client_secret` | Yes | OAuth2 client secret |
| `grant_type` | Minimal | OAuth2 grant type (defaults to `client_credentials`) |
| `country` | Yes | Country code (e.g. `MW`) |
| `currency` | Yes | Currency code (e.g. `MWK`) |
| `private_key` | Yes | Private key used for signing |
| `pin` | Yes | Airtel Money PIN |
| `auto_authorise` | Minimal | Auto-authenticate on `AirtelService` construction (default `false`) |

The `Config` class validates the presence of `client_id`, `client_secret`, and `grant_type` on instantiation; missing or empty values throw an `AirtelServiceException`.

### Environments

Two base URLs are shipped:

- **Development/UAT:** `https://openapiuat.airtel.mw`
- **Production:** `https://openapi.airtel.mw`

`Config::getApiUrl()` returns the development URL when the app environment is `local` or `null`, otherwise production.

---

## Quick Start

```php
use Mlangeni\Machinjiri\Core\Container;
use Mlangeni\Machinjiri\Services\Airtel\AirtelService;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Collections;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Disbursement;

$container = new Container();

// 1. Authenticate (instance method on AirtelService)
$airtel = new AirtelService($container);
// or resolve it from the service container
$airtel = $container->resolve(AirtelService::class);


$airtel->authorize(toSession: true);

// 2. Collect a payment from a customer (USSD push)
$result = Collections::ussdPush('991234567', 5000);

// 3. Disburse funds to a customer
$result = Disbursement::disburse('991234567', 2500, 'NORMAL', 'B2C');
```

---

## Authentication

The `Authorize` class handles OAuth2 token retrieval from Airtel's `/auth/oauth2/token` endpoint. Obtain it via `AirtelService::authorize()`:

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelService;

$airtel = new AirtelService(app());
$auth = $airtel->authorize(toSession: true);
```

Or directly:

```php
use Mlangeni\Machinjiri\Services\Airtel\Authentication\Authorize;
use Mlangeni\Machinjiri\Services\Airtel\Config;

$config = new Config($container);
$auth = new Authorize($config, $cacheManager, toSession: true);
```

### Available Methods

| Method | Return | Description |
|--------|--------|-------------|
| `isAuthorized()` | `bool` | Whether authentication succeeded |
| `getAccessToken()` | `?string` | The bearer token |
| `getTokenType()` | `?string` | Token type (typically `Bearer`) |
| `getTokenExpiry()` | `?int` | Token lifetime in seconds |

### Token Persistence

- **Cache:** Tokens are cached via the Machinjiri `CacheManager` under a generated ULID key with the token's `expires_in` TTL.
- **Session:** When `toSession: true` is passed, the token is stored in `$_SESSION[Authorize::SESSION_NAME]` (`AirtelServiceAuthentication`). The `Request` class attaches `Authorization`, `X-Country`, and `X-Currency` headers whenever a session token is present.

---

## MSISDN Normalization & Validation

The `Msisdn` class normalizes and validates Airtel MSISDNs across all 15 Airtel operating countries. It uses a fluent interface and respects the default country set in `Config.php` (`client.country`).

```php
use Mlangeni\Machinjiri\Services\Airtel\Msisdn;

// Fluent usage — specify country per call
$normalized = Msisdn::make('KE')->number('0712345678')->normalize(); // +254712345678
$isValid    = Msisdn::make('MW')->number('0991234567')->validate();   // true
$isAirtel   = Msisdn::make('NG')->number('08021234567')->isAirtel();  // true

// Chain country changes on the same instance
$msisdn = Msisdn::make('MW');
$malawi  = $msisdn->number('0991234567')->normalize(); // +265991234567
$kenya   = $msisdn->country('KE')->number('0712345678')->normalize(); // +254712345678

// Use default country from Config (client.country)
$normalized = Msisdn::fromConfig()->number('0991234567')->normalize();
$normalized = Msisdn::normalizeWithDefault('0991234567'); // static shortcut

// Validate for a specific country statically
$isAirtel = Msisdn::validateFor('IN', '9876543210'); // true

// Convert formats
$local    = Msisdn::make('MW')->number('+265991234567')->toLocal();  // 0991234567
$national = Msisdn::make('MW')->number('0991234567')->toNational();   // 991234567

// Inspect country metadata
$country  = Msisdn::make('KE')->getCountry();        // KE
$name     = Msisdn::make('KE')->getCountryName();    // Kenya
$code     = Msisdn::make('KE')->getDialingCode();    // +254
$region   = Msisdn::make('KE')->getRegion();         // East Africa
$all      = Msisdn::supportedCountries();            // ['MW', 'IN', 'NG', ...]
```

### Supported Countries

| Code | Country | Dialing Code | Region | Airtel Prefixes |
|------|---------|-------------|--------|-----------------|
| MW | Malawi | +265 | East Africa | 77, 99 |
| IN | India | +91 | South Asia | 70-99 |
| NG | Nigeria | +234 | West Africa | 701, 703, 705, 706, 708, 802, 808, 901, 902, 907, 908, 909 |
| KE | Kenya | +254 | East Africa | 70-79 |
| TZ | Tanzania | +255 | East Africa | 65, 66, 68, 71, 74, 78 |
| UG | Uganda | +256 | East Africa | 70, 71, 74, 75, 77, 78 |
| ZM | Zambia | +260 | East/Southern Africa | 94-97 |
| RW | Rwanda | +250 | East Africa | 72, 73, 78 |
| CD | DRC | +243 | Francophone Africa | 8, 9 |
| CG | Congo (Republic) | +242 | Francophone Africa | 0, 9 |
| GA | Gabon | +241 | Francophone Africa | 0, 6, 7 |
| TD | Chad | +235 | Francophone Africa | 6, 7, 9 |
| NE | Niger | +227 | Francophone Africa | 8, 9 |
| MG | Madagascar | +261 | Indian Ocean | 3 |
| SC | Seychelles | +248 | Indian Ocean | 2 |

### Behavior

- Accepts local (`0991234567`), national (`265991234567`), and international (`+265991234567`) formats.
- Strips whitespace and dashes (`+265 99 123 45 67` → `+265991234567`).
- Validates against the selected country's Airtel prefixes.
- Returns `+{countryCode}{nationalDigits}` on `normalize()`.
- Throws `AirtelServiceException` on invalid input or unsupported country.
- Default country is read from `Config::getCountry()` (set via `client.country` in config). Falls back to `MW` (Malawi) when Config is unavailable.

---

The `Collections` class exposes the merchant collection endpoints.

### USSD Push

Initiates a payment request that prompts the customer to approve the transaction on their handset.

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Collections;

$response = Collections::ussdPush(
    msisdn: '991234567',
    amount: 5000,
    currency: 'MWK', // optional, defaults to MWK
    country: 'MW',   // optional, defaults to MW
);
```

**Behavior:**
- Generates a unique ULID reference used as both the transaction `reference` and `id`.
- Sends a signed JSON payload to `/merchant/v1/payments/`.
- Returns the decoded response body on `200 OK`; otherwise throws an `AirtelServiceException` containing the reference.

### Refund

```php
$response = Collections::refund('TX123456789');
```

POSTs the transaction ID to `/standard/v1/payments/refund`.

### Enquiry

```php
$response = Collections::enquire('TX123456789');
```

Performs a `GET` on `/standard/v1/payments/{transactionId}`.

---

## Merchant Collections

The `MerchantCollections` class handles merchant registration, fetch, payment transfers, enquiry, and refunds.

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\MerchantCollections;

// Register a merchant
$response = MerchantCollections::register(
    relationshipId: 'REL-123',
    name: 'Merchant Name',
    msisdn: '991234567',
);

// Fetch merchant details
$response = MerchantCollections::fetch();

// Transfer payment from payer to merchant
$response = MerchantCollections::transfer(
    amount: 5000,
    relationshipId: 'REL-123',
    msisdn: '991234567',
    reference: 'TXN-REF-001', // optional, auto-generated if omitted
    context: ['note' => 'payment for goods'],
);

// Enquire a transaction
$response = MerchantCollections::enquire('TX123456789');

// Refund a transaction
$response = MerchantCollections::refund('TX123456789');
```

**Behavior:**
- `register` POSTs to `/merchant-collection/v1/merchant` with relationship ID, name, and account MSISDN.
- `fetch` performs a `GET` on `/merchant-collection/v1/fetch`.
- `transfer` POSTs to `/merchant-collection/v1/payments` with payee relationship ID, payer MSISDN, generated transaction ID, amount, and reference.
- `enquire` performs a `GET` on `/merchant-collection/v1/payments/{transactionId}`.
- `refund` POSTs the transaction ID to `/merchant-collection/v1/payments/refund`.
- Returns the decoded response body on `200 OK`; otherwise throws an `AirtelServiceException`.

---

## Airtel Money Disbursements

The `Disbursement` class handles payouts to customers.

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Disbursement;

$response = Disbursement::disburse(
    msisdn: '991234567',
    amount: 2500,
    walletType: 'NORMAL',
    transactionType: 'B2C'
);
```

**Behavior:**
- Generates a ULID reference.
- Encrypts the PIN before transmission.
- Signs the JSON payload using `Encryption::buildSignedHeaders()` and sends it to `/standard/v3/disbursements`.
- Returns the decoded response on `200 OK`; otherwise throws an `AirtelServiceException` with the reference.

### Disbursement Enquiry

```php
$response = Disbursement::enquire('TX123456789');
```

Performs a `GET` on `/standard/v3/disbursements/{transactionId}`.

---

## Airtel Money IOP Disbursements

The `IOPDisbursement` class handles inter-operator (IOP) payments and institution/user enquiries.

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\IOPDisbursement;

// Enquire institutions by category (BANK, MNO, MERCHANT, PSB)
$institutions = IOPDisbursement::enquireInstitution('MNO');

// Enquire a user
$user = IOPDisbursement::enquireUser('MSISDN', '991234567', 'INST-CODE', 'MNO', ['note' => 'ctx']);

// Make an IOP payment
$response = IOPDisbursement::pay(5000, 'MSISDN', '991234567', 'INST-CODE', 'MNO', 'MWK');

// Query a transaction
$status = IOPDisbursement::getTransaction('TX123456789');
```

**Behavior:**
- `enquireInstitution` POSTs to `/interops/v1/institutions/` with a validated category.
- `enquireUser` POSTs to `/interops/v1/user-info/` with payee details.
- `pay` POSTs to `/interops/v1/payments/`, encrypting the PIN and signing the payload.
- `getTransaction` performs a `GET` on `/interops/v1/payments/{transactionId}`.

---

## Bank to Wallet

The `BankToWallet` class handles bank-to-wallet payments.

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\BankToWallet;

$response = BankToWallet::payment('991234567', 5000, 'MOBILE', 'top-up', ['note' => 'ctx']);

$status = BankToWallet::enquire('TX123456789');
```

**Behavior:**
- `payment` POSTs to `/bank-to-wallet/v1/payments/`.
- `enquire` performs a `GET` on `/bank-to-wallet/v1/payments/{transactionId}`.

---

## Overdraft Loans

The `OverDraftLoans` class handles Airtel overdraft loan operations.

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans\OverDraftLoans;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans\LoanBuilder;

// Build a loan application payload
$loan = LoanBuilder::builder()
    ->status(true)
    ->statusText('PROCESSED')
    ->authCode('AUTH-CODE')
    ->message('Loan applied')
    ->loanId('PARTNER-LOAN-ID')
    ->amount(5000)
    ->fees(100)
    ->outstandingAmount(5100)
    ->dueDate('2025-12-31')
    ->buildForApplication();

// Apply for a loan
$response = OverDraftLoans::apply($loan);

// Build a repayment payload
$repayment = LoanBuilder::builder()
    ->status(true)
    ->statusText('PROCESSED')
    ->authCode('AUTH-CODE')
    ->message('Repayment')
    ->loanId('PARTNER-LOAN-ID')
    ->amountPaid(5000)
    ->principleAmountPaid(4900)
    ->feesPaid(100)
    ->totalOutstanding(0)
    ->isCleared(true)
    ->buildForRepayment();

// Repayment
$response = OverDraftLoans::repayment($repayment);

// User KYC
$response = OverDraftLoans::userKYC('991234567');

// Transaction enquiry
$response = OverDraftLoans::enquire('TXN-ID', 'LOAN-ID');

// Notify
$response = OverDraftLoans::notify('991234567', ['message' => '...']);
```

---

## Loan Lifecycle Manager

The `LifecycleManager` class handles the full Airtel loan lifecycle — updates, applications, repayments, and customer opt-ins — via the Airtel arch-in callback endpoints.

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans\LifecycleManager;
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Loans\LoanBuilder;

// Build a loan application payload
$loan = LoanBuilder::builder()
    ->statusText('PROCESSED')
    ->authCode('AUTH-CODE')
    ->message('Loan applied')
    ->loanId('LOAN-123')
    ->loanType('OVERDRAFT')
    ->msisdn('991234567')
    ->partnerCode('PARTNER-001')
    ->amount(5000)
    ->fees(100)
    ->outstandingAmount(4900)
    ->dueDate('2025-12-31')
    ->id();

// Update loan lifecycle (status, amount, fees, outstanding)
$response = LifecycleManager::updateLoan($loan);

// Apply for a new loan
$response = LifecycleManager::apply($loan);

// Repay a loan
$repayment = LoanBuilder::builder()
    ->statusText('PROCESSED')
    ->authCode('AUTH-CODE')
    ->message('Repayment received')
    ->loanId('LOAN-123')
    ->partnerCode('PARTNER-001')
    ->amountPaid(5000)
    ->principleAmountPaid(4900)
    ->feesPaid(100)
    ->totalOutstanding(0)
    ->transactionId('TXN-001')
    ->isCleared(true);

$response = LifecycleManager::repay($repayment);

// Opt a customer into a loan product
$response = LifecycleManager::optIn('991234567', 'PARTNER-001', 'OVERDRAFT', 'INDIVIDUAL');
```

**Behavior:**
- `updateLoan` POSTs to `/arch-in/web/callback/loans/update/{partnerCode}`.
  - Validates that amount, fees, and outstanding amount are all greater than zero.
  - Validates the loan type against supported loan types (`LoanBuilder::$loanTypes`).
- `apply` POSTs to `/arch-in/web/callback/loans/disbursement/{partnerCode}` with the loan application details.
- `repay` POSTs to `/arch-in/web/callback/loans/repayment/{partnerCode}` with repayment details including cleared status.
- `optIn` POSTs to `/arch-in/web/callback/loans/optin/{partnerCode}` with customer MSISDN, product, and customer type.
- All methods return the decoded response body on `200 OK`; otherwise throw an `AirtelServiceException`.

---

## Cash-In / Cash-Out

### Cash-In

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\CashIn;

$response = CashIn::payment('991234567', 5000, ['note' => 'top-up']);
```

POSTs to `/standard/v1/cashin/`. Use `CashIn::status($transId)` to query `/standard/v1/payments/{transId}`.

### Cash-Out

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\CashOut;

$response = CashOut::payment('991234567', 5000, ['note' => 'withdrawal']);
```

POSTs to `/standard/v1/cashout/`. Use `CashOut::status($transId)` to query the transaction.

---

## Remittance

The `Remittance` class handles cross-network money transfers.

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Remittance;

// Check eligibility
$eligible = Remittance::checkEligibility('991234567', 5000);

// Transfer
$result = Remittance::transfer(
    msisdn: '991234567',
    amount: 5000,
    payerCountry: 'MW',
    payerFirstname: 'John',
    payerLastname: 'Doe',
);

// Status
$status = Remittance::status('EXT-TRANSACTION-ID', 'MW');

// Refund
$result = Remittance::refund('EXT-TRANSACTION-ID', 'MW');
```

Endpoints: `/openapi/moneytransfer/v2/validate`, `/openapi/moneytransfer/v2/credit`, `/openapi/moneytransfer/v2/checkstatus`, `/openapi/moneytransfer/v2/refund`.

---

## Transaction Summary

```php
use Mlangeni\Machinjiri\Services\Airtel\AirtelMoney\Transaction;

$summary = Transaction::summary();
```

GETs `/merchant/v1/transactions`.

---

## KYC Inquiry

```php
use Mlangeni\Machinjiri\Services\Airtel\KYC\AirtelKYC;

$kyc = AirtelKYC::inquire('991234567');
```

POSTs to `/standard/v1/users/{msisdn}` and returns the customer's KYC data. Throws `AirtelServiceException` on failure.

---

## Notifications

```php
use Mlangeni\Machinjiri\Services\Airtel\Notification\Notifier;

$result = Notifier::notify(
    partnerCode: 'PARTNER_CODE',
    customerMsisdn: '991234567',
    message: ['title' => 'Loan Approved', 'body' => 'Your loan has been approved.'],
);
```

POSTs the notification payload to `/arch-in/web/callback/loans/notify/{partnerCode}`.

---

## Encryption & Signing

The `Encryption` class provides RSA/AES helpers used by the disbursement and remittance flows.

| Method | Description |
|--------|-------------|
| `request()` | Fetches encryption keys from `/v1/rsa/encryption-keys` |
| `getKey()` | Returns the encryption key from the response |
| `encrypt(array $data)` | HMAC-SHA256 signs the payload with the retrieved key, base64-encoded |
| `buildSignedHeaders(string $payloadJson)` | Produces `x-key` and `x-signature` headers |

### `buildSignedHeaders()` Flow

1. Generates a random 256-bit AES key and 128-bit IV.
2. Encrypts the JSON payload with **AES-256-CBC**.
3. Base64-encodes the ciphertext into the `x-signature` header.
4. Concatenates `base64(aesKey):base64(iv)` and encrypts it with the Airtel **RSA public key** (PKCS#1 padding) into the `x-key` header.

```php
use Mlangeni\Machinjiri\Services\Airtel\Encryption\Encryption;

$payload = json_encode(['example' => 'data']);
$headers = Encryption::buildSignedHeaders($payload);
// $headers === ['x-key' => '...', 'x-signature' => '...']
```

---

## Error Handling

All library-specific failures throw `Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException`, which extends the framework's `MachinjiriException`.

```php
use Mlangeni\Machinjiri\Services\Airtel\Exceptions\AirtelServiceException;

try {
    Collections::ussdPush('991234567', 5000);
} catch (AirtelServiceException $e) {
    error_log($e->getMessage());
}
```

### Common Exceptions

| Scenario | Message |
|----------|---------|
| Missing config | `Config for Airtel Service not found` |
| Empty client block | `Invalid Airtel Client credentials` |
| Missing credential | `Invalid Airtel Client credential{requirement}` |
| Not authenticated | `Airtel Client not Authenticated. Call AirtelService::authorise() first.` |
| Failed request | `Unable to complete request: {error}` |
| Failed transaction | `Unable to complete transaction. Reference: {reference}` |
| Failed disbursement enquiry | `Unable to enquire transaction. TransId: {transactionId}` |
| Failed KYC | `Failed to inquire Customer KYC` |
| Failed notification | `Unable to send notification to {msisdn}` |
| AES encryption failure | `AES encryption failed: {openssl error}` |
| RSA encryption failure | `RSA encryption failed` |

---

## Testing

The library does not ship a bundled test suite. Run the host application's test suite with:

```bash
composer test
```

or directly:

```bash
vendor/bin/phpunit
```

---

## License

This library is released under a **Proprietary / Commercial License**. See the [LICENSE](LICENSE) file for full terms.

---

## Authors

- **Precious Lyson** — Developer ([precious.lyson@gmail.com](mailto:precious.lyson@gmail.com))
- **Mlangeni Group** — Company ([mlangenigroupqm@gmail.com](mailto:mlangenigroupqm@gmail.com))