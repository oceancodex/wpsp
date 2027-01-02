<?php

/** Khai báo tối thiểu khi plugin không cài phpfastcache, để test PhpFastCacheStore với một pool giả. */

namespace Phpfastcache\Core\Pool;

if (!interface_exists(ExtendedCacheItemPoolInterface::class)) {
	interface ExtendedCacheItemPoolInterface {

		public function getItem(string $key);

		public function hasItem(string $key): bool;

		public function save($item): bool;

	}
}

namespace Phpfastcache\Core\Item;

if (!interface_exists(ExtendedCacheItemInterface::class)) {
	interface ExtendedCacheItemInterface {

		public function getKey(): string;

		public function isHit(): bool;

		public function get(): mixed;

		public function set(mixed $value): static;

		public function expiresAfter(int|\DateInterval|null $time): static;

	}
}
