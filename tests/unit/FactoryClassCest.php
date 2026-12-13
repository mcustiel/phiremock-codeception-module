<?php

use Codeception\Exception\ConfigurationException;
use Mcustiel\Phiremock\Client\Factory;
use Mcustiel\Phiremock\Codeception\Util\FactoryClass;

class FactoryClassCest
{
    public function defaultConfigProvidesDefaultFactory(UnitTester $I): void
    {
        $factoryClass = new FactoryClass('default');

        $I->assertSame(Factory::class, $factoryClass->asString());
        $I->assertInstanceOf(Factory::class, $factoryClass->getInstance());
    }

    public function subclassFactoryIsAccepted(UnitTester $I): void
    {
        $factoryClass = new FactoryClass(TestPhiremockClientFactory::class);

        $I->assertSame(TestPhiremockClientFactory::class, $factoryClass->asString());
        $I->assertInstanceOf(TestPhiremockClientFactory::class, $factoryClass->getInstance());
    }

    public function invalidFactoryClassIsRejected(UnitTester $I): void
    {
        $I->expectThrowable(
            new ConfigurationException(
                sprintf('%s does not extend %s', stdClass::class, Factory::class)
            ),
            function (): void {
                new FactoryClass(stdClass::class);
            }
        );
    }
}

class TestPhiremockClientFactory extends Factory
{
}
