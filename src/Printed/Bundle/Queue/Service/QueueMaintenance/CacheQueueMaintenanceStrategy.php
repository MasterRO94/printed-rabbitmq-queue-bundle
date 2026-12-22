<?php

declare(strict_types=1);

namespace Printed\Bundle\Queue\Service\QueueMaintenance;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Class CacheQueueMaintenanceStrategy
 *
 * Queue maintenance strategy, that uses a cache key to track whether the maintenance mode is on or off.
 *
 * This strategy doesn't suffer from the issue mentioned in FilesystemQueueMaintenanceStrategy, but
 * requires a cache solution.
 *
 * Caveat 1: if many of your project's environments (e.g. test environments) share one cache solution
 * (i.e. the same cache server), then it's your job to handle cache keys clashes from these environments.
 * Any PSR-6 cache pool works. Give it a namespace, e.g. with Symfony's cache adapters:
 *
 *   rabbitmq_queue_bundle_cache:
 *     class: Symfony\Component\Cache\Adapter\RedisAdapter
 *     arguments:
 *       - '@redis_client'
 *       - 'my_project_%kernel.environment%'
 *
 * When done, provide this service's name via this bundle's configuration. WARNING: if you normally
 * namespace your cache with deployments' build times (or any other value, that uniquely identify
 * your project's deployments), then you must NOT use the same technique in the cache driver for this
 * bundle, because you'd run into the same problem FilesystemQueueMaintenanceStrategy suffers from.
 * E.g. the following namespace is wrong and will silently fail:
 * 'my_project_%kernel.environment%_%deployment.build_timestamp%'
 *
 * It's best to namespace the cache driver with the vhost of the deployment (the same idea as Rabbitmq's
 * vhosts). For the same reason, do not use a pool from framework.cache.pools without setting
 * framework.cache.prefix_seed: its default namespace contains the project directory, which usually
 * changes with every deployment.
 */
class CacheQueueMaintenanceStrategy implements QueueMaintenanceStrategyInterface
{
    const CACHE_KEY = 'printed_rabbitmq_queue_bundle_queue_maintenance_mode_enabled_marker';

    public function __construct(
        private readonly CacheItemPoolInterface $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function isEnabled(): bool
    {
        return $this->cache->hasItem(static::CACHE_KEY);
    }

    /**
     * @inheritdoc
     */
    public function enable(): void
    {
        $result = $this->cache->save($this->cache->getItem(static::CACHE_KEY)->set(time()));

        if ($result) {
            return;
        }

        throw new RuntimeException(join(' ', [
            "Couldn't enable queue maintenance mode, because saving the maintenance marker in",
            'cache server failed for unknown reason. Please check, whether the cache server is running',
            'and whether your cache configuration is correct.',
        ]));
    }

    /**
     * @inheritdoc
     */
    public function disable(): void
    {
        $result = $this->cache->deleteItem(static::CACHE_KEY);

        if ($result) {
            return;
        }

        /*
         * This method can't throw exceptions, because this would potentially abort a build process
         * after database migrations are already run. Logging an error message is the only safe
         * thing I can do here. At least it allows deployers to see in the build logs, that there
         * was an issue.
         */
        $this->logger->error(join(' ', [
            "Couldn't disable queue maintenance mode, because removing the maintenance marker in",
            'cache server failed for unknown reason. Please check, whether the cache server is running',
            'and whether your cache configuration is correct.',
        ]));
    }
}
