<?php

use Codeception\Configuration;
use Codeception\Exception\ConfigurationException;
use Mcustiel\Phiremock\Codeception\Util\DirectoryPath;

class DirectoryPathCest
{
    public function testWindowsFullPath(UnitTester $I): void
    {
        $path = 'C:\\phiremock-directory-path-' . $this->uniqueSuffix();

        $I->expectThrowable(
            new ConfigurationException('Could not find the configured expectations path: ' . $path),
            function () use ($path): void {
                DirectoryPath::createAbsoluteOrRelativeToCodeceptionDir($path);
            }
        );
    }

    public function testLinuxFullPath(UnitTester $I): void
    {
        $path = sys_get_temp_dir() . '/phiremock-directory-path-' . $this->uniqueSuffix();

        $I->expectThrowable(
            new ConfigurationException('Could not find the configured expectations path: ' . $path),
            function () use ($path): void {
                DirectoryPath::createAbsoluteOrRelativeToCodeceptionDir($path);
            }
        );
    }

    public function testRelativePathIsResolvedFromProjectDirectory(UnitTester $I): void
    {
        $relativePath = 'tests/_output/phiremock-directory-path-' . $this->uniqueSuffix();
        $absolutePath = Configuration::projectDir() . $relativePath;
        $I->assertTrue(mkdir($absolutePath));

        try {
            $directoryPath = DirectoryPath::createAbsoluteOrRelativeToCodeceptionDir($relativePath);

            $I->assertSame($absolutePath, $directoryPath->asString());
        } finally {
            rmdir($absolutePath);
        }
    }

    public function testCreateAndGetInstanceCreatesMissingDirectory(UnitTester $I): void
    {
        $path = sys_get_temp_dir() . '/phiremock-directory-path-' . $this->uniqueSuffix();
        $I->assertFalse(is_dir($path));

        try {
            $directoryPath = DirectoryPath::createAndGetInstance($path);

            $I->assertSame($path, $directoryPath->asString());
            $I->assertTrue(is_dir($path));
        } finally {
            if (is_dir($path)) {
                rmdir($path);
            }
        }
    }

    public function testWindowsFullPathWithForwardSlashes(UnitTester $I): void
    {
        try {
            DirectoryPath::createAbsoluteOrRelativeToCodeceptionDir('C:/PotatoPhiremock');
        } catch (ConfigurationException $e) {
            $I->assertSame(
                'Could not find the configured expectations path: C:/PotatoPhiremock',
                $e->getMessage()
            );
        }
    }

    public function testWindowsUncPath(UnitTester $I): void
    {
        try {
            DirectoryPath::createAbsoluteOrRelativeToCodeceptionDir('\\\\PotatoPhiremock\\share');
        } catch (ConfigurationException $e) {
            $I->assertSame(
                'Could not find the configured expectations path: \\\\PotatoPhiremock\\share',
                $e->getMessage()
            );
        }
    }
  
    private function uniqueSuffix(): string
    {
        return bin2hex(random_bytes(8));
    }
}
