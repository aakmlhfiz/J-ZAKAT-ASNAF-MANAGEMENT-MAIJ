<?php

namespace Tests\Unit;

use App\Support\IcMasker;
use PHPUnit\Framework\TestCase;

class IcMaskerTest extends TestCase
{
    public function test_it_masks_a_plain_twelve_digit_ic(): void
    {
        $this->assertSame('******-**-5555', IcMasker::mask('900101015555'));
    }

    public function test_it_masks_a_hyphenated_ic(): void
    {
        $this->assertSame('******-**-5555', IcMasker::mask('900101-01-5555'));
    }

    public function test_it_returns_a_dash_for_an_empty_ic(): void
    {
        $this->assertSame('—', IcMasker::mask(null));
        $this->assertSame('—', IcMasker::mask(''));
    }

    public function test_it_masks_short_or_invalid_values(): void
    {
        $this->assertSame('****', IcMasker::mask('123'));
        $this->assertSame('—', IcMasker::mask('abc'));
    }
}
