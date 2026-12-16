<?php

/**
 * Aphiria
 *
 * @link      https://www.aphiria.com
 * @copyright Copyright (C) 2026 David Young
 * @license   https://github.com/aphiria/aphiria/blob/1.x/LICENSE.md
 */

declare(strict_types=1);

namespace Aphiria\Framework\Tests\Console\Commands\Preload;

use Aphiria\Framework\Console\Commands\Preload\OpcacheFileDiscovery;
use Aphiria\Framework\Console\Commands\Preload\PreloadException;
use PHPUnit\Framework\TestCase;

class OpcacheFileDiscoveryTest extends TestCase
{
    public function testDefaultStatusGetterUsesOpcache(): void
    {
        try {
            $files = new OpcacheFileDiscovery()->discoverFiles();
            $this->assertIsArray($files);
        } catch (PreloadException $ex) {
            // OPcache is unavailable or disabled in this environment (eg CLI without opcache.enable_cli)
            $this->assertNotEmpty($ex->getMessage());
        }
    }

    public function testDiscoverFilesAppliesCustomExcludePatterns(): void
    {
        $discovery = self::createDiscovery([
            ['hits' => 1, 'full_path' => '/app/src/Foo.php'],
            ['hits' => 1, 'full_path' => '/app/vendor/foo/Bar.php'],
        ]);

        $this->assertSame(['/app/src/Foo.php'], $discovery->discoverFiles(['/vendor/']));
    }

    public function testDiscoverFilesExcludesFilesBelowMinHits(): void
    {
        $discovery = self::createDiscovery([
            ['hits' => 4, 'full_path' => '/app/src/Cold.php'],
            ['hits' => 5, 'full_path' => '/app/src/Hot.php'],
        ]);

        $this->assertSame(['/app/src/Hot.php'], $discovery->discoverFiles([], 5));
    }

    public function testDiscoverFilesFiltersTestFiles(): void
    {
        $discovery = self::createDiscovery([
            ['hits' => 1, 'full_path' => '/app/src/Foo.php'],
            ['hits' => 1, 'full_path' => '/app/tests/Bar.php'],
            ['hits' => 1, 'full_path' => '/app/src/FooTest.php'],
            ['hits' => 1, 'full_path' => '/app/vendor/phpunit/phpunit/Baz.php'],
        ]);

        $this->assertSame(['/app/src/Foo.php'], $discovery->discoverFiles());
    }

    public function testDiscoverFilesReturnsResultsSortedAlphabetically(): void
    {
        $discovery = self::createDiscovery([
            ['hits' => 1, 'full_path' => '/app/src/B.php'],
            ['hits' => 1, 'full_path' => '/app/src/A.php'],
        ]);

        $this->assertSame(['/app/src/A.php', '/app/src/B.php'], $discovery->discoverFiles());
    }

    public function testDiscoverFilesSkipsScriptsWithMissingData(): void
    {
        $discovery = self::createDiscovery([
            ['full_path' => '/app/src/NoHits.php'],
            ['hits' => 1],
            ['hits' => 1, 'full_path' => '/app/src/Foo.php'],
        ]);

        $this->assertSame(['/app/src/Foo.php'], $discovery->discoverFiles());
    }

    public function testDiscoverFilesThrowsExceptionWhenOpcacheStatusIsFalse(): void
    {
        $this->expectException(PreloadException::class);
        $this->expectExceptionMessage('Could not get OPcache status - OPcache may be disabled');

        new OpcacheFileDiscovery(static fn(): bool => false)->discoverFiles();
    }

    public function testDiscoverFilesThrowsExceptionWhenScriptsAreMissing(): void
    {
        $this->expectException(PreloadException::class);
        $this->expectExceptionMessage('No scripts found in OPcache');

        new OpcacheFileDiscovery(static fn(): array => [])->discoverFiles();
    }
    /**
     * Creates a discovery whose OPcache status contains the input scripts
     *
     * @param array<mixed> $scripts The OPcache scripts
     * @return OpcacheFileDiscovery The discovery
     */
    private static function createDiscovery(array $scripts): OpcacheFileDiscovery
    {
        return new OpcacheFileDiscovery(static fn(): array => ['scripts' => $scripts]);
    }
}
