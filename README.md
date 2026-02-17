# YII3-CACHE-REDIS

The package provides the [PSR-16](https://www.php-fig.org/psr/psr-16/) cache using the [Redis](https://github.com/phpredis/phpredis) PHP extension.

See also:

 - [YII3-CACHE-SESSION-HANDLER](https://github.com/klsoft-web/yii3-cache-session-handler) - The package implements the SessionHandlerInterface using the [PSR-16](https://www.php-fig.org/psr/psr-16/) cache for storage
 
## Requirement

- PHP 8.1 or higher.
- [Redis](https://github.com/phpredis/phpredis) PHP extension 6.0.0 or higher.

## Installation

```bash
composer require klsoft/yii3-cache-redis
```

## How to use

### 1. Configure the CacheInterface.

Example:

```php
use Yiisoft\Cache\CacheInterface;
use Yiisoft\Cache\Cache;
use Klsoft\Yii3CacheRedis\RedisCache;

return [
    // ...
    CacheInterface::class => [
        'class' => Cache::class,
        '__construct()' => [
            'handler' => new RedisCache(
                new Redis([
                    'host' => $params['redisHost'],
                    'port' => $params['redisPort'],
                    'database' => $params['redisDatabase']
                ])
            )
        ],
    ]
];
```

### 2. Cache the data.

Example:

```php
namespace MyNamespace;

use Yiisoft\Cache\CacheInterface;

final class ProductRepository implements ProductRepositoryInterface
{
    private const TOP_PRODUCTS = 'top_poroducts';

    public function __construct(
        private CacheInterface $cache,
        private int            $cacheDuration)
    {
    }

    public function getTopProducts(int $numberOfTopProducts): array
    {
        return $this->cache->getOrSet(
            ProductRepository::TOP_PRODUCTS,
            function () use ($numberOfTopProducts) {
                return $this->getTopProductsFromDb($numberOfTopProducts);
            },
            $this->cacheDuration);
    }
}
```
