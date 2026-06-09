<?php

namespace Tests\Unit;

use App\Enums\CardStatus;
use App\Support\Cpf;
use PHPUnit\Framework\TestCase;

class DomainValueTest extends TestCase
{
    public function test_cpf_is_normalized_and_masked(): void
    {
        $this->assertSame('00000000000', Cpf::unmask('000.000.000-00'));
        $this->assertSame('000.000.000-00', Cpf::mask('00000000000'));
    }

    public function test_printed_status_uses_the_persisted_value(): void
    {
        $this->assertSame('Impresso', CardStatus::PRINTED->value);
    }
}
