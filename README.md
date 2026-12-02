# Sift Bindings [![CircleCI](https://circleci.com/gh/SiftScience/sift-php.svg?style=svg)](https://circleci.com/gh/SiftScience/sift-php)


## Installation

### With Composer

1. Add siftscience/sift-php as a composer dependency

```shell script
composer require siftscience/sift-php
```

2. Now `SiftClient` will be autoloaded into your project.

```php
require 'vendor/autoload.php';

$sift = new SiftClient([
    'api_key' => 'my_api_key',
    'account_id' => 'my_account_id'
]);

// or

Sift::setApiKey('my_api_key');
Sift::setAccountId('my_account_id');
$sift = new SiftClient();
```


### Manually

1. Download the latest release.

2. Extract into a folder in your project root named "sift-php".

3. Include `SiftClient` in your project like this:

    ```php
    require 'sift-php/lib/SiftRequest.php';
    require 'sift-php/lib/SiftResponse.php';
    require 'sift-php/lib/SiftClient.php';
    require 'sift-php/lib/Sift.php';


    $sift = new SiftClient([
        'api_key' => 'my_api_key',
        'account_id' => 'my_account_id'
    ]);
    ```


## Usage

### Track an event
To learn more about the Events API visit our [developer docs](https://developers.sift.com/docs/php/events-api/overview).

**Optional Params**
- `return_score`: `:true` or `:false`
- `return_action`: `:true` or `:false`
- `return_workflow_status`: `:true` or `:false`
- `return_route_info`: `:true` or `:false`
- `force_workflow_run`: `:true` or `:false`
- `include_score_percentiles`: `:true` or `:false`
- `warnings`: `:true` or `:false`
- `abuse_types`: `["payment_abuse", "content_abuse", "content_abuse", "account_abuse", "legacy", "account_takeover"]`
- `return_signals`: list of signal aliases, e.g. `["country", "ip_network"]` (see [Return signals](#return-signals))

Here's an example that sends a `$transaction` event to Sift.
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->track('$transaction', [
    '$user_id' => '23056',
    '$user_email' => 'buyer@gmail.com',
    '$seller_user_id' => '2371',
    '$transaction_id' => '573050',
    '$currency_code' => 'USD',
    '$amount' => 15230000,
    '$time' => 1327604222,
    'seller_user_email' => 'seller@gmail.com',
    'trip_time' => 930,
    'distance_traveled' => 5.26,
]);
```

#### Return signals
Pass `return_signals` to `track` to get signal values back in the response.
```php
$response = $sift->track('$create_order', [
    '$user_id' => '23056',
    '$order_id' => 'ORDER-28168441',
], [
    'return_score' => true,
    'return_signals' => ['country', 'ip_network', 'account_age_days'],
]);
$signals = $response->body['score_response']['signals'] ?? null;
$signalErrors = $response->body['score_response']['signal_errors'] ?? null;
```
- Needs a synchronous option (`return_score`, `return_action` or `return_workflow_status`); without one the server ignores `return_signals`. The client does not enable one for you.
- At most 15 aliases per request; the server rejects the whole request above that. The client does not enforce the limit or validate alias names.
- Blank and non-string entries are dropped, entries are trimmed and de-duplicated; nothing is sent if the list ends up empty.
- Every value in `signals` is a string (even numeric ones, e.g. `"412.0"`) and may be `null`; a `null` value is kept as a key with a null value.
- Per-alias failures (e.g. `INVALID_SIGNAL`, `NOT_SUPPORTED_FOR_PRODUCT`) appear in `signal_errors`; the request still succeeds. Treat error values as open-ended strings.
- Both fields are absent when `return_signals` was not used. The list of aliases is maintained by Sift; see our [developer docs](https://developers.sift.com/docs/php/events-api/overview).

### Label a user as good/bad
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->label('23056', [
    '$is_bad' => true,
    '$abuse_type' => 'promotion_abuse'
]);
```

### Unlabel a user
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->unlabel('23056', ['abuse_type' => 'content_abuse']);
```

### Get a user's score
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->score('23056');
$response->body['scores']['payment_abuse']['score']; // => 0.030301357270181357
```

### Get the status of a workflow run
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->getWorkflowStatus('my_run_id');
$response->body['state']; // => "running"
```

### Get the latest decisions for a user
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->getUserDecisions('example_user');
$response->body['decisions']['account_abuse']['decision']['id']; // => "ban_user"
```

### Get the latest decisions for an order
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->getOrderDecisions('example_order');
$response->body['decisions']['payment_abuse']['decision']['id']; // => "ship_order"
```

### Get the latest decisions for a session
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->getSessionDecisions('example_user', 'example_session');
$response->body['decisions']['account_takeover']['decision']['id']; // => "session_decision"
```

### List of configured Decisions
**Optional Params**
 - `entity_type`: `user` or `order` or `session`
 - `abuse_types`: `["payment_abuse", "content_abuse", "content_abuse",
   "account_abuse", "legacy", "account_takeover"]`

```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $this->client->getDecisions(['entity_type' => 'example_entity_type','abuse_types' => 'example_abuse_types']);
$response->isOk()
```

### Apply decision to a user
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->applyDecisionToUser('example_user','example_decision','example_source',['analyst' => 'analyst@example.com']
$response->isOk()
```

### Apply decision to an order
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->applyDecisionToOrder('example_user','example_order','example_decision','example_source',['analyst' => 'analyst@example.com']
$response->isOk()
```

### Apply decision to a session
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->applyDecisionToSession('example_user','example_session','example_decision','example_source',['analyst' => 'analyst@example.com']
$response->isOk()
```
### Creates a new webhook with a specified URL.
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->postWebhooks(["payload_type" => "ORDER_V1_0",
    "status"=> "active",
    "url"=> "https://example1.com/",
    "enabled_events" => ['$create_order'],
    "name"=> "My webhook name",
    "description"=> "This is a webhook!"]);
$response->isOk()
```
### Retrieves a webhook when given an ID.
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->retrieveWebhook('webhook_id');
$response->isOk()
```
### List All Webhooks
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->listAllWebhooks();
$response->isOk()
```
### Update a Webhook
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->updateWebhook('webhook_id', ["payload_type" => "ORDER_V1_0",
    "status"=> "active",
    "url"=> "https://example1.com/",
    "enabled_events" => ['$create_order'],
    "name"=> "My webhook name update",
    "description"=> "This is a webhook! update"]);
$response->isOk()
```
### Deletes a webhook when given an ID.
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->deleteWebhook('webhook_id');
$response->isOk()
```

### Global Profile

Global Profile is a **server-side** API: the API key needs the `GLOBAL_PROFILE_API` permission. Never use the key in client-side or mobile code.

#### Get a Global Profile by user ID
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->getGlobalProfile('some_user_id', ['global_only' => false, 'include_own_data' => true]);
$response->isOk();
$response->body['profile_summary']['identity_found'];
```
- `$user_id` (required): non-blank string; an `InvalidArgumentException` is thrown otherwise.
- `global_only` (optional, server default `false`) and `include_own_data` (optional, server default `true`) are sent only when you set them. `global_only` restricts the profile to Sift Global Network data; `include_own_data` controls whether your account's own data is included.

#### Look up a Global Profile by attributes
```php
$sift = new SiftClient(['api_key' => 'my_api_key', 'account_id' => 'my_account_id']);
$response = $sift->lookupGlobalProfile('buyer@example.com', '+14806918794', ['global_only' => false]);
$response->isOk();
```
- `$email` (required): trimmed, non-empty, at most 320 characters. A request with only a phone is invalid.
- `$phone` (optional): omitted from the request when null or blank. Must be E.164: a leading `+`, then country code and number, 8 to 15 digits after the `+`, first digit 1-9 (e.g. `+14806918794`, `+442071838750`, `+61291234567`). Spaces, hyphens, dots and parentheses are stripped and the stripped value is sent. National formats such as `(480) 691-8794` and `001 480 691 8794` are not accepted by the SDK and throw an `InvalidArgumentException`.
- `global_only` (optional, server default `false`): sent only when you set it.
- A lookup records the supplied email (and phone) in your Sift account as a synthetic user. Do not call it for data you do not want recorded.

Both methods return a `SiftResponse` (or `null` if the request could not be sent, like the other client methods); `global_only` and `include_own_data` must be booleans; the parsed JSON is in `$response->body`. When `profile_summary.identity_found` is `false`, `identity_age`, `user_decisions`, `chargebacks`, `orders`, `transactions` and `locations` are `null`. Failures return a non-zero `$response->apiStatus` (and `$response->httpStatusCode` such as 400); `isOk()` is false.

| status | error_code | Meaning |
|---|---|---|
| 0 | - | success |
| 51 | INVALID_API_KEY | key malformed or missing |
| 52 | UNAUTHORIZED | key does not belong to `account_id` |
| 53 | PERMISSION_DENIED / ENTITLEMENT_REQUIRED | key lacks GLOBAL_PROFILE_API, or tenant not entitled |
| 55 | INVALID_PARAMETER | bad parameter (blank user id, missing email, etc.) |
| -4 | RATE_LIMIT_EXCEEDED | per-account limit; retry with backoff |
| -1 | SERVER_ERROR | unexpected error |

## Contributing
Run the tests from the project root with [PHPUnit](http://phpunit.de) like this:

```php
composer update
composer exec phpunit -v -- --bootstrap vendor/autoload.php test
```


## Updating Packagist

1. Update `composer.json` to reflect the new version, as well as any
   new requirements then merge changes into master.

2. Create a [new release](https://github.com/SiftScience/sift-php/releases)
    with the version number and use it as the description.
    [Packagist](https://packagist.org/packages/siftscience/sift-php) will
    automatically deploy a new package via the configured webhook.

## HTTP connection pooling

You can substantially improve the performance of `SiftClient` by using HTTP connection pooling.
Because standard PHP/fastcgi deployments don't have a mechanism for persisting connections between
requests, the easiest way to pool connections is by routing requests through a proxy like Apache httpd or nginx.

**[Apache httpd](https://httpd.apache.org/)**

```apache
Listen 8081

...

LoadModule proxy_module .../mod_proxy.so
LoadModule proxy_http_module .../mod_proxy_http.so
LoadModule ssl_module .../mod_ssl.so

<VirtualHost localhost:8081>
    ServerName api.sift.com
    SSLProxyEngine on
    SSLProxyVerify require
    SSLProxyVerifyDepth 3
    SSLProxyCACertificateFile ...
    ProxyPass / https://api.sift.com/
</VirtualHost>
```

**[nginx](https://www.nginx.com/)**

```nginx
# Read more about nginx keepalive: https://www.nginx.com/blog/tuning-nginx/#keepalive
upstream sift {
    server api.sift.com:443;
    keepalive 16;
}

server {
    listen localhost:8081;
    server_name api.sift.com;

    location / {
        proxy_pass https://sift;
        proxy_http_version 1.1;
        proxy_set_header Connection "";
        proxy_ssl_verify on;
        proxy_ssl_verify_depth 3;
        proxy_ssl_trusted_certificate ...;
        proxy_ssl_name api.sift.com;
        proxy_ssl_server_name on;
    }
}
```

For Debian-based distributions, the certificate file is `/etc/ssl/certs/ca-certificates.crt`

Then, instantiate `SiftClient` to route requests through the proxy:

```php
$sift = new SiftClient([
    'api_key' => 'my_api_key',
    'account_id' => 'my_account_id',
    'api_endpoint' => 'http://api.sift.com',
    'curl_opts' => [CURLOPT_CONNECT_TO => ['api.sift.com:80:localhost:8081']],
]);
```

## Integration testing app

For testing the app with real calls it is possible to run the integration testing app,
it makes calls to almost all our public endpoints to make sure the library integrates
well. At the moment, the app is run on every merge to master

#### How to run it locally

1. Add env variable `ACCOUNT_ID` with the valid account id
2. Add env variable `API_KEY` with the valid Api Key associated from the account
3. Run the following under the project root folder
```
# install the lib from the local source code
composer install -n
# run the app
php test_integration_app/main.php
```

## License

MIT
