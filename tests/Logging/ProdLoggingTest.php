<?php

declare(strict_types=1);

namespace App\Tests\Logging;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class ProdLoggingTest extends TestCase
{
    public function testLogsAreStreamedToStderrAsJson(): void
    {
        $main = $this->prodHandlers()['main'];

        $this->assertSame('stream', $main['type']);
        $this->assertSame('php://stderr', $main['path']);
        $this->assertSame('monolog.formatter.json', $main['formatter']);
    }

    public function testDeprecationsAreDroppedInProd(): void
    {
        $handlers = $this->prodHandlers();

        $this->assertSame('null', $handlers['deprecation']['type']);
        $this->assertSame(['deprecation'], $handlers['deprecation']['channels']);
        $this->assertContains('!deprecation', $handlers['main']['channels']);
    }

    /** @return array<string, array<string, mixed>> */
    private function prodHandlers(): array
    {
        return Yaml::parseFile(\dirname(__DIR__, 2) . '/config/packages/monolog.yaml')['when@prod']['monolog']['handlers'];
    }
}
