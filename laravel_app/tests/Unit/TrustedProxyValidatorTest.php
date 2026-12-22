<?php

namespace Tests\Unit;

use App\Support\TrustedProxyValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class TrustedProxyValidatorTest extends TestCase
{
    public function test_empty_configuration_is_allowed(): void
    {
        $this->assertSame([], TrustedProxyValidator::validate(''));
    }

    public function test_exact_ipv4_address_is_allowed(): void
    {
        $this->assertSame(
            ['127.0.0.1'],
            TrustedProxyValidator::validate('127.0.0.1'),
        );
    }

    public function test_valid_ipv4_cidr_is_allowed(): void
    {
        $this->assertSame(
            ['10.20.0.0/16'],
            TrustedProxyValidator::validate('10.20.0.0/16'),
        );
    }

    public function test_wildcard_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('wildcard "*" is not allowed');

        TrustedProxyValidator::validate('*');
    }

    public function test_invalid_cidr_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid TRUSTED_PROXIES CIDR');

        TrustedProxyValidator::validate('10.20.0.0/not-a-prefix');
    }

    public function test_overbroad_ipv4_cidr_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('overbroad or invalid');

        TrustedProxyValidator::validate('0.0.0.0/0');
    }
}
