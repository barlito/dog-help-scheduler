<?php

declare(strict_types=1);

namespace App\Tests\Logging;

use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;

final class ExceptionLoggingTest extends KernelTestCase
{
    public function testNotFoundAndMethodNotAllowedAreNotLoggedAsErrors(): void
    {
        $handler = $this->dispatch(new NotFoundHttpException('No route found'));
        $this->dispatch(new MethodNotAllowedHttpException(['GET']), $handler);

        $this->assertSame([], array_filter(
            $handler->getRecords(),
            static fn ($record): bool => $record->level->value >= Level::Warning->value,
        ));
    }

    public function testRealExceptionIsStillLoggedAsAnError(): void
    {
        $handler = $this->dispatch(new \RuntimeException('boom'));

        $this->assertTrue($handler->hasRecordThatContains('boom', Level::Critical));
    }

    private function dispatch(\Throwable $throwable, ?TestHandler $handler = null): TestHandler
    {
        self::bootKernel();
        $container = self::getContainer();

        $handler ??= new TestHandler();
        $logger = $container->get('monolog.logger.request');
        \assert($logger instanceof Logger);
        $logger->pushHandler($handler);

        $container->get('event_dispatcher')->dispatch(
            new ExceptionEvent(self::$kernel, Request::create('/'), HttpKernelInterface::MAIN_REQUEST, $throwable),
            KernelEvents::EXCEPTION,
        );

        return $handler;
    }
}
