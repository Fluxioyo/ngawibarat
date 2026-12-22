<?php

namespace App\Support;

use InvalidArgumentException;

final class TrustedProxyValidator
{
    public static function validate(string $configured): array
    {
        $configured = trim($configured);
        if ($configured === '') {
            return [];
        }

        $values = [];
        foreach (explode(',', $configured) as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                throw new InvalidArgumentException('TRUSTED_PROXIES contains an empty proxy entry.');
            }
            if ($entry === '*') {
                throw new InvalidArgumentException('TRUSTED_PROXIES wildcard "*" is not allowed.');
            }

            if (str_contains($entry, '/')) {
                $parts = explode('/', $entry);
                if (count($parts) !== 2) {
                    throw new InvalidArgumentException("Invalid TRUSTED_PROXIES CIDR: {$entry}");
                }

                [$address, $prefix] = $parts;
                if (!filter_var($address, FILTER_VALIDATE_IP)) {
                    throw new InvalidArgumentException("Invalid TRUSTED_PROXIES CIDR address: {$entry}");
                }
                if (!ctype_digit($prefix)) {
                    throw new InvalidArgumentException("Invalid TRUSTED_PROXIES CIDR prefix: {$entry}");
                }

                $prefix = (int) $prefix;
                if (str_contains($address, ':')) {
                    if ($prefix < 48 || $prefix > 128) {
                        throw new InvalidArgumentException("IPv6 TRUSTED_PROXIES CIDR is overbroad or invalid: {$entry}");
                    }
                } elseif ($prefix < 8 || $prefix > 32) {
                    throw new InvalidArgumentException("IPv4 TRUSTED_PROXIES CIDR is overbroad or invalid: {$entry}");
                }

                $values[] = $entry;
                continue;
            }

            if (!filter_var($entry, FILTER_VALIDATE_IP)) {
                throw new InvalidArgumentException("Invalid TRUSTED_PROXIES IP address: {$entry}");
            }

            $values[] = $entry;
        }

        return array_values(array_unique($values));
    }
}
