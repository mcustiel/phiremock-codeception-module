# Phiremock Codeception Module

Phiremock Codeception Module connects [Codeception](https://codeception.com/) tests to a [Phiremock Server](https://github.com/mcustiel/phiremock-server). Tests configure expectations, reset server state and verify received requests through the Codeception actor instead of calling the Phiremock REST API directly.

Phiremock Codeception Module gives you:

* Phiremock Client operations exposed through the Codeception actor.
* Expectations created with the Phiremock Client DSL or loaded from annotation JSON files.
* Automatic server resets before each test when `reset_before_each_test` is enabled.
* Request-count verification and access to the requests received by Phiremock Server.
* Listing of configured expectations and scenario state control.
* HTTP and HTTPS connections, including multiple named connections.
* Custom PSR-18 clients supplied through a factory.

[![Version](https://img.shields.io/packagist/v/mcustiel/phiremock-codeception-module)](https://packagist.org/packages/mcustiel/phiremock-codeception-module)
[![CI](https://github.com/mcustiel/phiremock-codeception-module/actions/workflows/ci.yml/badge.svg)](https://github.com/mcustiel/phiremock-codeception-module/actions/workflows/ci.yml)
[![Packagist Downloads](https://img.shields.io/packagist/dm/mcustiel/phiremock-codeception-module)](https://packagist.org/packages/mcustiel/phiremock-codeception-module)

## Requirements

- PHP 8.3 or newer for the current 4.x development line. The published 3.x release line supports PHP 8.2 or newer.
- Codeception 5.
- Composer.
- `ext-json` (required by Phiremock Client).
- A running Phiremock Server 3.x instance. The module does not start Phiremock Server; use Phiremock Codeception Extension 5.x or start the server yourself.
- A [PSR-18](https://www.php-fig.org/psr/psr-18/)-compatible HTTP client. Guzzle HTTP Client 8 is used by default and is optional when a custom client is supplied through the factory.

The module 4.x development line targets Phiremock Client 3.x, Phiremock Server 3.x and Phiremock Codeception Extension 5.x. The module 3.x release line targets Phiremock Server 2.x; use the release line that matches the major version of Phiremock Server.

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

Phiremock Codeception Module connects to Phiremock Server but does not start it. To start the server automatically for each suite, install and enable [Phiremock Codeception Extension](https://github.com/mcustiel/phiremock-codeception-extension):

```bash
composer require --dev mcustiel/phiremock-codeception-extension:^5.0 mcustiel/phiremock-server:^3.0
```

Then configure the extension as described in its documentation.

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

The module accepts the following options:

| Option | Default | Description |
| --- | --- | --- |
| `host` | `localhost` | Host where Phiremock Server is listening. |
| `port` | `8086` | Port where Phiremock Server is listening. |
| `reset_before_each_test` | `false` | Resets Phiremock Server before each test. |
| `expectations_path` | Codeception data directory followed by `/phiremock-expectations` | Directory containing the expectation JSON files used by annotations. |
| `client_factory` | `default` | Factory class extending `Mcustiel\Phiremock\Client\Factory`. |
| `secure` | `false` | Connects to Phiremock Server through HTTPS. |
| `extra_connections` | `[]` | Additional named Phiremock Server connections. |

The legacy `expectationsPath` and `resetBeforeEachTest` options are still accepted, but they are deprecated and emit a message through Codeception's debug output. Use `expectations_path` and `reset_before_each_test` in new configuration.

### host

Specifies the host where Phiremock Server is listening. Hostnames, IPv4 addresses and IPv6 addresses are accepted.

**Default:** `localhost`

### port

Specifies the port where Phiremock Server is listening. It must be between `1` and `65535`.

**Default:** `8086`

### reset_before_each_test

When `true`, the module resets Phiremock Server before each test: runtime expectations are removed, static expectations configured on the server are reloaded, scenario states are reset and stored request history is cleared. The expectations declared by the test's `@expectation` annotations are created after the reset. Annotation expectations are loaded before every Cest test whether this option is enabled or not.

**Default:** `false`

### expectations_path

Specifies the directory containing the expectation JSON files referenced by `@expectation` annotations. Relative paths are resolved from the Codeception project directory; absolute paths are used as they are. A configured directory must already exist. The default directory is created when the module is initialized.

**Default:** the Codeception data directory followed by `/phiremock-expectations`, normally `tests/_data/phiremock-expectations`.

### secure

When `true`, the module connects to Phiremock Server through HTTPS instead of HTTP. The bundled default HTTP client does not verify TLS certificates, which is convenient for the self-signed certificates commonly used in tests. Supply a custom client through `client_factory` with certificate verification enabled when validation is required.

**Default:** `false`

### client_factory

Specifies the fully qualified class name of a factory that provides the PSR-18 client used by Phiremock Client. The class must extend `Mcustiel\Phiremock\Client\Factory` and be autoloadable by the project's Composer autoloader. The module creates the client with the factory's `createDefault()` method and then calls `createPhiremockClient()` with the configured host, port and scheme. The value `default` selects the built-in Phiremock Client factory.

**Default:** `default`

### extra_connections

A map of additional Phiremock Server connections, keyed by connection name. Each entry is merged with the built-in defaults, not with the top-level module configuration, so set every option that must differ explicitly. Each connection has its own `host`, `port`, `secure`, `client_factory`, `expectations_path` and `reset_before_each_test` settings, its own Phiremock Client and its own request history.

The name `default` is reserved for the main connection. Configuring an extra connection with that name raises a `ModuleException`.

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

The default factory uses Guzzle HTTP Client 8 as the PSR-18 client. Phiremock Client's bundled adapter disables TLS certificate verification and uses a 30-second request timeout and a 10-second connection timeout.

To supply a different PSR-18 client, extend `Mcustiel\Phiremock\Client\Factory` and override `createRemoteConnection()`:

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
            'verify'          => true,
            'timeout'         => 30,
            'connect_timeout' => 10,
        ]);
    }
}
```

Set `client_factory` to this class name in the module configuration:

```yaml
modules:
    enabled:
        - Phiremock:
            client_factory: \My\Namespace\FactoryWithCustomClient
```

The `http_errors` option must be `false` so that Phiremock Client can inspect error responses instead of Guzzle throwing an exception first. A custom PSR-18 client must also return `4xx` and `5xx` responses instead of throwing its own exceptions. When `secure` is enabled and the server uses a self-signed certificate, a custom client that verifies certificates must trust that certificate as a CA, or certificate verification must be disabled for that connection.

## Usage

The module adds the following methods to the Codeception actor. Methods use the main connection unless they are called on a connection returned by `takeConnection()`.

### expectARequestToRemoteServiceWithAResponse

Configures an expectation in Phiremock Server:

```php
<?php

use Mcustiel\Phiremock\Client\Phiremock;
use Mcustiel\Phiremock\Client\Utils\A;
use Mcustiel\Phiremock\Client\Utils\Is;
use Mcustiel\Phiremock\Client\Utils\Respond;

$I->expectARequestToRemoteServiceWithAResponse(
    Phiremock::on(
        A::getRequest()->andUrl(Is::equalTo('/some/url'))
    )->then(
        Respond::withStatusCode(203)->andBody('I am a response')
    )
);
```

The examples below assume the same imports.

### haveACleanSetupInRemoteService

Resets Phiremock Server to its initial state: runtime expectations are removed, static expectations configured on the server are reloaded, scenario states are reset and stored request history is cleared.

Annotation expectations are loaded automatically before each Cest test. Calling this method during a test removes them, so create or reload the expectations you need afterward.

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

Resets the state of all scenarios to the initial state, `Scenario.START`.

```php
<?php

$I->haveCleanScenariosInRemoteService();
```

### seeRemoteServiceReceived

Verifies that Phiremock Server received matching requests exactly the given number of times. The request does not need to have a configured expectation. Phiremock API requests are not counted. The method raises an `Exception` when the count differs.

```php
<?php

$I->seeRemoteServiceReceived(1, A::getRequest()->andUrl(Is::equalTo('/some/url')));
```

### dontHaveLoggedRequestsToRemoteService

Clears the stored request history and resets the request counter. Configured expectations and scenario states are preserved.

```php
<?php

$I->dontHaveLoggedRequestsToRemoteService();
```

### didNotReceiveRequestsInRemoteService

Deprecated alias of `dontHaveLoggedRequestsToRemoteService()`. Its name sounds like an assertion, so use the replacement in new tests.

```php
<?php

$I->didNotReceiveRequestsInRemoteService();
```

### grabRequestsMadeToRemoteService

Returns the requests received by Phiremock Server that match the supplied conditions. Each entry is a `stdClass` object with `method`, `url`, `headers`, `cookies` and `body` properties. Phiremock API requests are excluded.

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

Returns a named Phiremock connection. The main connection is named `default`. Calling `takeConnection()` on an extra connection raises a `ModuleException`; an unknown connection name raises an `InvalidArgumentException`.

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

The module loads the file `get_client_timeout.json` before the test and registers it through Phiremock Client. The file uses the [Phiremock expectation JSON format](https://github.com/mcustiel/phiremock-common#expectation-formats). Annotation expectations are loaded only for the default connection and only in Cest tests. Subdirectories are supported:

```php
<?php

/**
 * @expectation("edge_cases/get_client_timeout")
 */
```

Repeat the annotation to load more than one expectation file:

```php
<?php

/**
 * @expectation("test_first_get")
 * @expectation("test_second_get")
 */
```

The following annotation formats are accepted:

```text
@expectation get_client_timeout
@expectation get_client_timeout.json
@expectation "get_client_timeout"
@expectation "get_client_timeout.json"
@expectation(get_client_timeout)
@expectation(get_client_timeout.json)
@expectation("get_client_timeout")
```

File name stems may contain letters, digits, underscores, hyphens, dots and `/` subdirectory separators; the `.json` extension is optional. Paths containing `..` are rejected.

An unparseable annotation or a missing expectation file throws `Codeception\Exception\ParseException` while the test is prepared, so the test fails instead of running without its expected mocks.

## Error handling

Phiremock Client transport failures are reported as `Psr\Http\Client\ClientExceptionInterface`. Unexpected Phiremock Server responses and malformed JSON raise `RuntimeException`.

Invalid configuration raises `Codeception\Exception\ConfigurationException` during module setup. Examples are a `client_factory` class that does not extend `Mcustiel\Phiremock\Client\Factory` and an `expectations_path` directory that does not exist. Invalid host or port values raise `InvalidArgumentException`.

`takeConnection()` raises `InvalidArgumentException` for an unknown connection name and `Codeception\Exception\ModuleException` when it is called on an extra connection. The configuration also raises a `ModuleException` when an extra connection uses the reserved name `default`. `seeRemoteServiceReceived()` raises an `Exception` when the received request count differs. A malformed or missing `@expectation` annotation raises `Codeception\Exception\ParseException` and fails the test.

## Development

Clone the repository and install the dependencies:

```bash
composer install
```

Run all suites:

```bash
./run-tests.sh
```

`run-tests.sh` generates `tests/_data/certificate-cert.pem` and `tests/_data/certificate-key.key` with `tests/generate-certificate.sh` when either file is missing, then runs `./vendor/bin/codecept run`. The extension configured in `codeception.yml` starts an HTTP instance on port `18080` and an HTTPS instance on port `18081` for the acceptance suite. The extension is scoped to the acceptance suite, so unit tests run without starting Phiremock Server.

Continuous integration runs the tests on PHP 8.3, 8.4, 8.5 and 8.6 and checks the coding standard with PHP-CS-Fixer. The project follows the coding standard configured in `.php-cs-fixer.dist.php`. If you have PHP-CS-Fixer installed, run:

```bash
php-cs-fixer fix
```

## See also

* [Phiremock Server](https://github.com/mcustiel/phiremock-server) - the HTTP mocking server used by the module.
* [Phiremock Client](https://github.com/mcustiel/phiremock-client) - the PHP client that the module exposes.
* [Phiremock Common](https://github.com/mcustiel/phiremock-common) - shared expectation model and JSON converters.
* [Phiremock Codeception Extension](https://github.com/mcustiel/phiremock-codeception-extension) - starts and stops Phiremock Server for Codeception suites.
* [Examples in tests](https://github.com/mcustiel/phiremock-codeception-module/tree/master/tests/acceptance) - usage examples in this repository's acceptance suite.

## Contributing

Pull requests are welcome. Please run the tests and the coding standard fixer before submitting a change, and update this documentation when you change the public behavior.

## License

Phiremock Codeception Module is released under the GPL-3.0-or-later license. See [LICENSE](LICENSE) for the full text.
