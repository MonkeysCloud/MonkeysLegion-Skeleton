<?php

declare(strict_types=1);

namespace App\Service;

use Closure;
use LogicException;
use MonkeysLegion\Contracts\ResetInterface;
use MonkeysLegion\Database\Connection\ConnectionManager;
use MonkeysLegion\Database\Contracts\ConnectionManagerInterface;
use MonkeysLegion\Framework\Application;
use MonkeysLegion\Framework\Kernel;
use MonkeysLegion\Framework\Runtime\TransactionGuard;
use MonkeysLegion\I18n\LocaleManager;
use MonkeysLegion\I18n\Translator;
use MonkeysLegion\Telemetry\Tracing\TracerInterface;
use MonkeysLegion\Tenancy\Context\TenantContext;
use Psr\Http\Server\RequestHandlerInterface;

/** Compose cleanup for the stock skeleton's opt-in, fully buffered worker pipeline. */
final class SequentialWorker
{
    public static function create(string $basePath): RequestHandlerInterface
    {
        $app = Application::createWorker($basePath);
        $container = $app->boot();
        $locales = $container->get(LocaleManager::class);
        $translator = $container->get(Translator::class);
        $tracer = $container->get(TracerInterface::class);
        $transactions = $container->get(TransactionGuard::class);
        if (
            !$locales instanceof LocaleManager
            || !$translator instanceof Translator
            || !$tracer instanceof TracerInterface
            || !$transactions instanceof TransactionGuard
        ) {
            throw new LogicException('The worker container must provide the expected cleanup services.');
        }
        $defaultTranslationLocale = $translator->getLocale();

        $cleanup = [
            $locales->reset(...),
            static function () use ($translator, $defaultTranslationLocale): void {
                $translator->setLocale($defaultTranslationLocale);
                $translator->clearMissingTranslations();
            },
            static function () use ($tracer): void {
                $active = $tracer->getActiveSpan();
                $tracer->setActiveSpan(null);
                if ($active !== null && !$active->hasEnded()) {
                    $active->end();
                }
                foreach (array_reverse($tracer->getSpans()) as $span) {
                    if (!$span->hasEnded()) {
                        $span->end();
                    }
                }
                $tracer->flush();
            },
        ];
        if (class_exists(TenantContext::class)) {
            $cleanup[] = TenantContext::reset(...);
        }
        $connections = $container->get(ConnectionManagerInterface::class);
        if ($connections instanceof ConnectionManager) {
            $defaultConnection = $connections->getDefaultConnectionName();
            $cleanup[] = static function () use ($connections, $defaultConnection): void {
                $connections->resetSticky();
                $connections->setDefaultConnection($defaultConnection);
            };
            $observer = WorkerDatabaseTransactions::attach($connections);
            // Resetters run in reverse order: enlist first, then roll back, then reset routing.
            $cleanup[] = $transactions->reset(...);
            $cleanup[] = static fn () => $observer->enlistOpened($transactions);
        } else {
            // Custom managers and unmanaged connections still support explicit enlistment.
            $cleanup[] = $transactions->reset(...);
        }
        $resetters = array_map(
            static function (Closure $reset): ResetInterface {
                return new readonly class ($reset) implements ResetInterface {
                    public function __construct(private Closure $callback)
                    {
                    }

                    public function reset(): void
                    {
                        ($this->callback)();
                    }
                };
            },
            $cleanup,
        );

        return (new Kernel($container, $app))->sequentialHandler($resetters);
    }
}
