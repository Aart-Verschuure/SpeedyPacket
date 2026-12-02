<?php

namespace Tests\Unit;

use App\Support\QrCode;
use PHPUnit\Framework\TestCase;

class QrCodeTest extends TestCase
{
    public function test_a_qr_code_works_with_any_characters(): void
    {
        // Deze tekens passen niet in ISO-8859-1; daar crashte het label eerst op.
        $svg = QrCode::svg("Naar: Łukasz Wiśniewski\nAdres: Őrség 3");

        $this->assertStringStartsWith('<svg', $svg);
    }
}
