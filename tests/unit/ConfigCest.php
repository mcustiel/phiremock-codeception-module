<?php

use Mcustiel\Phiremock\Client\Factory;
use Mcustiel\Phiremock\Codeception\Util\Config;

class ConfigCest
{
    /** @var string */
    private $temporaryExpectationsPath;

    public function _before(): void
    {
        $this->temporaryExpectationsPath = sys_get_temp_dir() . '/phiremock-config-' . bin2hex(random_bytes(8));
        if (!mkdir($this->temporaryExpectationsPath, 0777, true) && !is_dir($this->temporaryExpectationsPath)) {
            throw new RuntimeException('Could not create temporary expectations directory');
        }
    }

    public function _after(): void
    {
        if (is_dir($this->temporaryExpectationsPath)) {
            rmdir($this->temporaryExpectationsPath);
        }
    }

    public function defaultConfigurationIsApplied(UnitTester $I): void
    {
        $defaultExpectationsPath = codecept_data_dir('phiremock-expectations');
        $pathExisted = is_dir($defaultExpectationsPath);
        $messages = [];

        try {
            $config = new Config(Config::DEFAULT_CONFIG, function (string $message) use (&$messages): void {
                $messages[] = $message;
            });

            $I->assertSame('localhost', $config->getHost()->asString());
            $I->assertSame(8086, $config->getPort()->asInt());
            $I->assertFalse($config->isResetBeforeEachTest());
            $I->assertFalse($config->isSecure());
            $I->assertSame($defaultExpectationsPath, $config->getExpectationsPath());
            $I->assertSame([], $config->getExtraConnectionsConfigs());
            $I->assertSame([], $messages);
        } finally {
            if (!$pathExisted && is_dir($defaultExpectationsPath)) {
                rmdir($defaultExpectationsPath);
            }
        }
    }

    public function deprecatedExpectationsPathIsUsed(UnitTester $I): void
    {
        $deprecatedPath = sys_get_temp_dir() . '/phiremock-deprecated-' . bin2hex(random_bytes(8));
        $I->assertTrue(mkdir($deprecatedPath));
        $messages = [];

        try {
            $config = new Config(
                $this->configWith(['expectationsPath' => $deprecatedPath]),
                function (string $message) use (&$messages): void {
                    $messages[] = $message;
                }
            );

            $I->assertSame($deprecatedPath, $config->getExpectationsPath());
            $I->assertCount(1, $messages);
            $I->assertStringContainsString('expectationsPath option is deprecated', $messages[0]);
        } finally {
            rmdir($deprecatedPath);
        }
    }

    public function deprecatedResetBeforeEachTestIsUsed(UnitTester $I): void
    {
        $messages = [];

        $config = new Config(
            $this->configWith([
                'expectations_path' => $this->temporaryExpectationsPath,
                'resetBeforeEachTest' => true,
            ]),
            function (string $message) use (&$messages): void {
                $messages[] = $message;
            }
        );

        $I->assertTrue($config->isResetBeforeEachTest());
        $I->assertCount(1, $messages);
        $I->assertStringContainsString('resetBeforeEachTest option is deprecated', $messages[0]);
    }

    public function extraConnectionsInheritDefaultsAndApplyOverrides(UnitTester $I): void
    {
        $messages = [];

        $config = new Config(
            $this->configWith([
                'expectations_path' => $this->temporaryExpectationsPath,
                'extra_connections' => [
                    'secondary' => [
                        'host' => 'secondary.example.test',
                        'port' => 9090,
                        'expectations_path' => $this->temporaryExpectationsPath,
                    ],
                ],
            ]),
            function (string $message) use (&$messages): void {
                $messages[] = $message;
            }
        );

        $extraConnections = $config->getExtraConnectionsConfigs();
        $I->assertArrayHasKey('secondary', $extraConnections);

        $secondary = $extraConnections['secondary'];
        $I->assertSame('secondary.example.test', $secondary->getHost()->asString());
        $I->assertSame(9090, $secondary->getPort()->asInt());
        $I->assertFalse($secondary->isSecure());
        $I->assertFalse($secondary->isResetBeforeEachTest());
        $I->assertSame($this->temporaryExpectationsPath, $secondary->getExpectationsPath());
        $I->assertInstanceOf(Factory::class, $secondary->getClientFactory());
        $I->assertSame([], $messages);
    }

    private function configWith(array $overrides): array
    {
        return array_merge(Config::DEFAULT_CONFIG, $overrides);
    }
}
