<?php

use Codeception\Exception\ParseException;
use Mcustiel\Phiremock\Codeception\Util\ExpectationAnnotationParser;

class ExpectationParserTestCest
{
    /** @var ExpectationAnnotationParser */
    private $parser;

    /** @var string|null */
    private $temporaryExpectationsPath;

    public function _before()
    {
        $this->parser = new ExpectationAnnotationParser(codecept_data_dir('_unique_expectations'));
    }

    public function _after(): void
    {
        if ($this->temporaryExpectationsPath === null || !is_dir($this->temporaryExpectationsPath)) {
            $this->temporaryExpectationsPath = null;
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->temporaryExpectationsPath, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }
        rmdir($this->temporaryExpectationsPath);
        $this->temporaryExpectationsPath = null;
    }

    public function jsonExtensionIsOptional()
    {
        $this->parser->parseExpectation("test_first_get");
        $this->parser->parseExpectation("test_first_get.json");
    }

    public function expectationNotFoundThrowsParseError(UnitTester $I)
    {
        $I->expectThrowable(ParseException::class, function () {
            $this->parser->parseExpectation("random.expectation");
        });
    }

    public function hyphenatedNamesArePreserved(UnitTester $I): void
    {
        $parser = $this->createParserWithFixtures(['my-expectation.json']);

        $I->assertSame(
            $this->temporaryExpectationsPath . '/my-expectation.json',
            $parser->parseExpectation('my-expectation')
        );
    }

    public function dottedNamesArePreserved(UnitTester $I): void
    {
        $parser = $this->createParserWithFixtures(['my.expectation.json']);

        $I->assertSame(
            $this->temporaryExpectationsPath . '/my.expectation.json',
            $parser->parseExpectation('my.expectation')
        );
    }

    public function subdirectoryPathsArePreserved(UnitTester $I): void
    {
        $parser = $this->createParserWithFixtures(['edge-cases/get_client_timeout.json']);

        $I->assertSame(
            $this->temporaryExpectationsPath . '/edge-cases/get_client_timeout.json',
            $parser->parseExpectation('edge-cases/get_client_timeout')
        );
    }

    public function pathTraversalIsRejected(UnitTester $I): void
    {
        try {
            $this->parser->parseExpectation('../_unique_expectations/test_first_get');
        } catch (ParseException $exception) {
            $I->assertStringContainsString('could not be parsed', $exception->getMessage());
            return;
        }

        $I->fail('Path traversal must not be accepted');
    }

    public function documentedAnnotationFormatsAreSupported(UnitTester $I): void
    {
        $parser = $this->createParserWithFixtures(['format-fixture.json']);
        $expectedPath = $this->temporaryExpectationsPath . '/format-fixture.json';

        foreach ([
            'format-fixture',
            'format-fixture.json',
            '(format-fixture)',
            '(format-fixture.json)',
            '"format-fixture"',
            '"format-fixture.json"',
            '("format-fixture")',
        ] as $annotation) {
            $I->assertSame($expectedPath, $parser->parseExpectation($annotation));
        }
    }

    private function createParserWithFixtures(array $relativePaths): ExpectationAnnotationParser
    {
        $directory = sys_get_temp_dir() . '/phiremock-expectations-' . bin2hex(random_bytes(8));
        if (!mkdir($directory, 0777, true) && !is_dir($directory)) {
            throw new RuntimeException("Could not create temporary directory $directory");
        }
        $this->temporaryExpectationsPath = $directory;

        foreach ($relativePaths as $relativePath) {
            $fullPath = $directory . '/' . $relativePath;
            $parentDirectory = dirname($fullPath);
            if (!is_dir($parentDirectory) && !mkdir($parentDirectory, 0777, true) && !is_dir($parentDirectory)) {
                throw new RuntimeException("Could not create temporary directory $parentDirectory");
            }
            if (file_put_contents($fullPath, '{}') === false) {
                throw new RuntimeException("Could not create temporary fixture $fullPath");
            }
        }

        return new ExpectationAnnotationParser($directory);
    }
}
