# Phiremock Codeception Module

Phiremock Codeception Module connects [Codeception](https://codeception.com/) tests to a [Phiremock Server](https://github.com/mcustiel/phiremock-server). It exposes Phiremock Client operations through the Codeception actor, so tests can configure expectations, reset state and verify received requests without speaking HTTP directly.

[![Packagist Version](https://img.shields.io/packagist/v/mcustiel/phiremock-codeception-module)](https://packagist.org/packages/mcustiel/phiremock-codeception-module)
[![CI](https://github.com/mcustiel/phiremock-codeception-module/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/mcustiel/phiremock-codeception-module/actions/workflows/ci.yml)
[![Packagist Downloads](https://img.shields.io/packagist/dm/mcustiel/phiremock-codeception-module)](https://packagist.org/packages/mcustiel/phiremock-codeception-module)

## Requirements

- PHP 8.3 or newer.
- Codeception 5.
- Composer.
- A [PSR-18](https://www.php-fig.org/psr/psr-18/)-compatible HTTP client. Guzzle HTTP Client 8 is used by default and is optional when a custom client is supplied through the factory.

The current development branch targets Phiremock Client 3.x, Phiremock Server 3.x and Phiremock Codeception Extension 5.x. Use the module release line that matches the major version of Phiremock Server.

## Installation

### Default installation through Composer

Add the module and its default HTTP client as development dependencies:

```json
    "require-dev": {
        "mcustiel/phiremock-codeception-module": "^4.0",
        "guzzlehttp/guzzle": "^8.0"
    }
```

**Note:** If version 4.0 is not yet available on Packagist, require the development branch:

```json
    "require-dev": {
        "mcustiel/phiremock-codeception-module": "dev-master",
        "guzzlehttp/guzzle": "^8.0"
    }
```

## Configuration

Enable the module in the suite configuration:

```yaml
modules:
    enabled:
        - Phiremock:
            host: phiremock-myhost.dev # Defaults to localhost
            port: 18080 # Defaults to 8086
            reset_before_each_test: false # Defaults to false
            expectations_path: /path/to/my/expectation/json/files # Defaults to the Codeception data dir + /phiremock-expectations
            client_factory: \My\ClientFactory # Defaults to 'default'
            secure: false # Defaults to false
            extra_connections: [] # Defaults to an empty list
```

### host

Specifies the host where Phiremock Server is listening.

**Default:** `localhost`

### port

Specifies the port where Phiremock Server is listening.

**Default:** `8086`

### reset_before_each_test

When `true`, the module resets Phiremock Server before each test and then loads the expectations declared by the test's `@expectation` annotations.

**Default:** `false`

### expectations_path

Specifies the directory containing expectation JSON files. Relative paths are resolved from the Codeception project directory; absolute paths are used as-is.

**Default:** the Codeception data directory followed by `/phiremock-expectations`, normally `tests/_data/phiremock-expectations`.

### secure

When `true`, the module connects to Phiremock Server through HTTPS instead of HTTP.

**Default:** `false`

### client_factory

Specifies the fully qualified class name of a factory that provides the PSR-18 client used by Phiremock Client. The class must extend `Mcustiel\Phiremock\Client\Factory`.

**Default:** `default`

### extra_connections

A map of additional Phiremock Server connections, keyed by connection name. Each connection inherits the module defaults and can override them. The name `default` is reserved for the main connection.

```yaml
modules:
    enabled:
        - Phiremock:
            host: phiremock-myhost.dev
            port: 18080
            secure: false
            extra_connections:
                secure-host:
                    host: phiremock-myhost.dev
                    port: 18081
                    secure: true
```

Use `takeConnection()` to work with a named connection:

```php
<?php

$I->takeConnection('secure-host')->haveACleanSetupInRemoteService();
```

The main connection is named `default`:

```php
<?php

$I->takeConnection('default')->haveACleanSetupInRemoteService();
```

### Overwriting the factory class

The default factory uses Guzzle HTTP Client 8. To supply a different PSR-18 client, extend `Mcustiel\Phiremock\Client\Factory` and override `createRemoteConnection()`:

```php
<?php

namespace My\Namespace;

use GuzzleHttp\Client as GuzzleClient;
use Mcustiel\Phiremock\Client\Factory;
use Psr\Http\Client\ClientInterface;

class FactoryWithCustomClient extends Factory
{
    public function createRemoteConnection(): ClientInterface
    {
        return new GuzzleClient([
            'http_errors'     => false,
            'allow_redirects' => false,
            'timeout'         => 30,
            'connect_timeout' => 10,
        ]);
    }
}
```

Set `client_factory` to this class name in the module configuration. The `http_errors` option must be `false` so that Phiremock Client can inspect error responses instead of Guzzle throwing first. A custom PSR-18 client must also return `4xx` and `5xx` responses instead of throwing its own exceptions.

## Usage

The module adds the following methods to the Codeception actor.

### expectARequestToRemoteServiceWithAResponse

Configures an expectation in Phiremock Server:

```php
<?php

$I->expectARequestToRemoteServiceWithAResponse(
    Phiremock::on(
        A::getRequest()->andUrl(Is::equalTo('/some/url'))
    )->then(
        Respond::withStatusCode(203)->andBody('I am a response')
    )
);
```

### haveACleanSetupInRemoteService

Resets Phiremock Server: runtime expectations are removed, server-preconfigured expectations are restored, scenario states are reset and stored request history is cleared. Annotated expectations are loaded automatically by the module at the start of each test; calling this method inside a test removes them, so re-create or reload the expectations you need afterward.

```php
<?php

$I->haveACleanSetupInRemoteService();
```

### dontExpectRequestsInRemoteService

Clears all configured expectations and stored request history, resetting the request counter. Scenario states are preserved. To clear requests without removing expectations, use `clearRequestsInRemoteService()`.

```php
<?php

$I->dontExpectRequestsInRemoteService();
```

### haveCleanScenariosInRemoteService

Resets the state of all scenarios to their initial state.

```php
<?php

$I->haveCleanScenariosInRemoteService();
```

### seeRemoteServiceReceived

Verifies that Phiremock Server received a matching request a given number of times. The request does not need to have a configured expectation.

```php
<?php

$I->seeRemoteServiceReceived(1, A::getRequest()->andUrl(Is::equalTo('/some/url')));
```

### didNotReceiveRequestsInRemoteService

Resets the request counter. This method is deprecated because its name sounds like an assertion; use `dontHaveLoggedRequestsToRemoteService()` instead.

```php
<?php

$I->didNotReceiveRequestsInRemoteService();
$I->dontHaveLoggedRequestsToRemoteService();
```

### grabRequestsMadeToRemoteService

Returns the requests received by Phiremock Server that match the supplied conditions:

```php
<?php

$requests = $I->grabRequestsMadeToRemoteService(
    A::getRequest()->andUrl(Is::equalTo('/some/url'))
);
```

### clearRequestsInRemoteService

Clears the requests stored by Phiremock Server and resets the request counter. Configured expectations and scenario states are preserved.

```php
<?php

$I->clearRequestsInRemoteService();
```

### listExpectationsFromRemoteService

Returns the expectations currently configured in Phiremock Server as an array of `Mcustiel\Phiremock\Domain\Expectation` objects.

```php
<?php

$expectations = $I->listExpectationsFromRemoteService();
```

### setScenarioState

Forces a scenario to a given state:

```php
<?php

$I->setScenarioState('scenarioName', 'newScenarioState');
```

### takeConnection

Returns a named Phiremock connection. The default connection is called `default`. An extra connection cannot take another connection.

```php
<?php

$I->takeConnection('connectionName')->expectARequestToRemoteServiceWithAResponse(
    Phiremock::on(A::getRequest()->andUrl(Is::equalTo('/some/url')))
        ->then(Respond::withStatusCode(200))
);
```

### @expectation annotations

Place expectation JSON files in the configured expectations directory and reference them from a Cest method:

```php
<?php

/**
 * @expectation("get_client_timeout")
 */
public function testTimeout(AcceptanceTester $I)
{
    // ...
}
```

The module loads the file `get_client_timeout.json` before the test. Annotation expectations are loaded for the default connection. Subdirectories are supported:

```php
<?php

/**
 * @expectation("edge_cases/get_client_timeout")
 */
```

These annotation formats are accepted:

```text
@expectation get_client_timeout
@expectation get_client_timeout.json
@expectation(get_client_timeout.json)
@expectation(get_client_timeout)
@expectation("get_client_timeout")
```

File name stems may contain letters, digits, underscores and `/` subdirectory separators; the `.json` extension is optional in annotations. Missing files or unparseable annotations are reported in Codeception debug output and cause annotation loading to be skipped without failing the test.

## Error handling

Phiremock Client transport failures surface as `Psr\Http\Client\ClientExceptionInterface`. Unexpected Phiremock Server responses and malformed JSON raise `RuntimeException`. Invalid configuration values, such as an unknown client factory class or an invalid host or port, raise Codeception `ConfigurationException` or `InvalidArgumentException` during module setup.

## Appendix

### See also

* Phiremock Server: https://github.com/mcustiel/phiremock-server
* Phiremock Client: https://github.com/mcustiel/phiremock-client
* Phiremock Common: https://github.com/mcustiel/phiremock-common
* Phiremock Codeception Extension: https://github.com/mcustiel/phiremock-codeception-extension
* Examples in tests: https://github.com/mcustiel/phiremock-codeception-module/tree/master/tests/acceptance

### Development

Install dependencies and run the full suite:

```bash
composer install
./run-tests.sh
```

`run-tests.sh` runs the HTTP suite and then the HTTPS configuration through the configured extension. Before running it, create `tests/_data/certificate-cert.pem` and `tests/_data/certificate-key.key` for the HTTPS instance; the script does not generate them. These certificates are ignored by Git.

### License

Phiremock Codeception Module is licensed under the GNU General Public License v3.0 or later. See [LICENSE](LICENSE).
