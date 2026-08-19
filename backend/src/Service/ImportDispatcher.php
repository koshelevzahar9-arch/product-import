<?php

declare(strict_types=1);

namespace App\Service;

use App\Message\ImportProductsMessage;
use App\MessageHandler\ImportProductsHandler;
use Psr\Container\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Messenger\Bridge\Amqp\Transport\AmqpTransportFactory;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;
use Symfony\Component\Messenger\Middleware\SendMessageMiddleware;
use Symfony\Component\Messenger\Transport\Sender\SendersLocator;
use Symfony\Component\Messenger\Transport\Serialization\PhpSerializer;
use Symfony\Component\Messenger\Transport\TransportInterface;
use Symfony\Component\Messenger\Worker;

final class ImportDispatcher
{
    /** @param array<string, mixed> $settings */
    public function __construct(
        private readonly array $settings,
        private readonly ImportProductsHandler $handler,
    ) {
    }

    public function dispatch(int $jobId): void
    {
        $this->bus()->dispatch(new ImportProductsMessage($jobId));
    }

    public function consume(): void
    {
        $transport = $this->transport();
        $bus = new MessageBus([
            new HandleMessageMiddleware(new HandlersLocator([
                ImportProductsMessage::class => [$this->handler],
            ])),
        ]);
        $worker = new Worker(['amqp' => $transport], $bus, new EventDispatcher());
        $worker->run();
    }

    private function bus(): MessageBusInterface
    {
        if (($this->settings['env'] ?? '') === 'test') {
            return new MessageBus([
                new HandleMessageMiddleware(new HandlersLocator([
                    ImportProductsMessage::class => [$this->handler],
                ])),
            ]);
        }
        $transport = $this->transport();
        $locator = new class ($transport) implements ContainerInterface {
            public function __construct(private readonly TransportInterface $amqp)
            {
            }

            public function get(string $id): mixed
            {
                return $this->amqp;
            }

            public function has(string $id): bool
            {
                return $id === 'amqp';
            }
        };

        return new MessageBus([
            new SendMessageMiddleware(new SendersLocator([
                ImportProductsMessage::class => ['amqp'],
            ], $locator)),
        ]);
    }

    private function transport(): TransportInterface
    {
        $factory = new AmqpTransportFactory();

        return $factory->createTransport((string) $this->settings['messenger_dsn'], [], new PhpSerializer());
    }
}
