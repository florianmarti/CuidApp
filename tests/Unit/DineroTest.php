<?php

namespace Tests\Unit;

use App\Support\Dinero;
use PHPUnit\Framework\TestCase;

class DineroTest extends TestCase
{
    public function test_convierte_texto_a_centavos_sin_decimales_flotantes(): void
    {
        $this->assertSame(35000, Dinero::aCentavos('350'));
        $this->assertSame(35050, Dinero::aCentavos('350.5'));
        $this->assertSame(35005, Dinero::aCentavos('350.05'));
        $this->assertSame(120050, Dinero::aCentavos('$1,200.50'));
        $this->assertSame(30, Dinero::aCentavos('0.30'));
    }

    public function test_rechaza_montos_invalidos(): void
    {
        $this->assertNull(Dinero::aCentavos('abc'));
        $this->assertNull(Dinero::aCentavos('-50'));
        $this->assertNull(Dinero::aCentavos('10.999'));
        $this->assertNull(Dinero::aCentavos(''));
    }

    public function test_formatea_centavos_como_pesos(): void
    {
        $this->assertSame('$350.00', Dinero::formato(35000));
        $this->assertSame('$1,200.05', Dinero::formato(120005));
        $this->assertSame('$0.30', Dinero::formato(30));
    }
}
