<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            'diez dígitos' => ['5512345678', '+525512345678'],
            'con espacios y paréntesis' => ['(55) 1234-5678', '+525512345678'],
            'formato viejo del MVP' => ['(551) 234 5678', '+525512345678'],
            'ya con +52' => ['+52 55 1234 5678', '+525512345678'],
            'celular con 521' => ['5215512345678', '+525512345678'],
            'muy corto' => ['12345', null],
            'vacío' => ['', null],
        ];
    }

    #[DataProvider('numbers')]
    public function test_normalize(string $raw, ?string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($raw));
    }

    public function test_display_and_whatsapp(): void
    {
        $this->assertSame('+52 55 1234 5678', PhoneNumber::display('+525512345678'));
        $this->assertSame('https://wa.me/525512345678', PhoneNumber::whatsappUrl('+525512345678'));
    }
}
