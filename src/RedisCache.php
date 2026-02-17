<?php

namespace Klsoft\Yii3CacheRedis;

use Redis;
use DateInterval;
use DateTimeImmutable;
use Traversable;
use Psr\SimpleCache\CacheInterface;

final class RedisCache implements CacheInterface
{
    /**
     * @param Redis $redis The Redis instance.
     *
     * @see https://github.com/phpredis/phpredis
     */
    public function __construct(private Redis $redis)
    {
    }

    /**
     * @inheritDoc
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $this->validateKey($key);
        $value = $this->redis->get($key);
        return $value === false ? $default : unserialize($value);
    }

    /**
     * @param string $key
     *
     * @throws InvalidArgumentException
     */
    private function validateKey(string $key): void
    {
        if (!is_string($key) || $key === '' || strpbrk($key, '{}()/\@:')) {
            throw new InvalidArgumentException('Invalid key value.');
        }
    }

    /**
     * @inheritDoc
     */
    public function set(string $key, mixed $value, DateInterval|int|null $ttl = null): bool
    {
        $this->validateKey($key);
        if ($ttl !== null) {
            return $this->redis->setex($key, $this->normalizeTtl($ttl), serialize($value));
        }
        return $this->redis->set($key, serialize($value));
    }

    /**
     * @param DateInterval|int $ttl
     *
     * @return int|null TTL value as UNIX timestamp.
     */
    private function normalizeTtl(DateInterval|int $ttl): ?int
    {
        if ($ttl instanceof DateInterval) {
            return (new DateTime('@0'))
                ->add($ttl)
                ->getTimestamp();
        }

        return $ttl;
    }

    /**
     * @inheritDoc
     */
    public function delete(string $key): bool
    {
        $this->validateKey($key);
        return $this->redis->del($key);
    }

    /**
     * @inheritDoc
     */
    public function clear(): bool
    {
        return $this->redis->flushAll();
    }

    /**
     * @inheritDoc
     */
    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $keys = $this->iterableToArray($keys);
        $this->validateKeys($keys);
        $values = array_fill_keys($keys, $default);
        foreach ($keys as $key) {
            $value = $this->redis->get($key);
            if ($value !== false) {
                $values[$key] = unserialize($value);
            }
        }
        return $values;
    }

    /**
     * Converts iterable to array.
     *
     * @return array
     */
    private function iterableToArray(iterable $iterable): array
    {
        return $iterable instanceof Traversable ? iterator_to_array($iterable) : (array)$iterable;
    }

    /**
     * @throws InvalidArgumentException
     */
    private function validateKeys(array $keys): void
    {
        foreach ($keys as $key) {
            $this->validateKey($key);
        }
    }

    /**
     * @inheritDoc
     */
    public function setMultiple(iterable $values, DateInterval|int|null $ttl = null): bool
    {
        $values = $this->iterableToArray($values);
        $keys = array_map('\strval', array_keys($values));
        $this->validateKeys($keys);
        foreach ($values as $key => $value) {
            if ($ttl !== null) {
                if ($this->redis->setex($key, $this->normalizeTtl($ttl), serialize($value)) === false) {
                    return false;
                }
            } else {
                if ($this->redis->set($key, serialize($value)) === false) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * @inheritDoc
     */
    public function deleteMultiple(iterable $keys): bool
    {
        $keys = $this->iterableToArray($keys);
        $this->validateKeys($keys);
        return $this->redis->del($keys);
    }

    /**
     * @inheritDoc
     */
    public function has(string $key): bool
    {
        $this->validateKey($key);
        return $this->redis->exists($key);
    }
}
