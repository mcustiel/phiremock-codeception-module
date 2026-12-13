<?php

use Codeception\Exception\ParseException;
use Codeception\Lib\Di;
use Codeception\Lib\ModuleContainer;
use Codeception\Module\Phiremock;
use Codeception\Test\Cest;
use Mcustiel\Phiremock\Codeception\Util\ExpectationAnnotationParser;

class PhiremockModuleCest
{
    public function missingExpectationAnnotationFailsTheTest(UnitTester $I): void
    {
        $this->assertAnnotationFailureIsPropagated($I, 'missingExpectation');
    }

    public function unparseableExpectationAnnotationFailsTheTest(UnitTester $I): void
    {
        $this->assertAnnotationFailureIsPropagated($I, 'unparseableExpectation');
    }

    private function assertAnnotationFailureIsPropagated(UnitTester $I, string $testMethod): void
    {
        $temporaryPath = $this->createTemporaryDirectory();

        try {
            $module = new Phiremock(
                new ModuleContainer(new Di(), []),
                ['expectations_path' => $temporaryPath]
            );
            $parserProperty = new ReflectionProperty(Phiremock::class, 'expectationsParser');
            $parserProperty->setValue($module, new ExpectationAnnotationParser($temporaryPath));
            $test = new Cest(new ExpectationAnnotationFailureFixture(), $testMethod, __FILE__);

            $I->expectThrowable(ParseException::class, function () use ($module, $test): void {
                $module->_before($test);
            });
        } finally {
            rmdir($temporaryPath);
        }
    }

    private function createTemporaryDirectory(): string
    {
        $path = sys_get_temp_dir() . '/phiremock-module-' . bin2hex(random_bytes(8));
        if (!mkdir($path, 0777, true) && !is_dir($path)) {
            throw new RuntimeException('Could not create temporary expectations directory');
        }

        return $path;
    }
}

class ExpectationAnnotationFailureFixture
{
    /** @expectation missing_fixture */
    public function missingExpectation(): void
    {
    }

    /** @expectation !!! */
    public function unparseableExpectation(): void
    {
    }
}
