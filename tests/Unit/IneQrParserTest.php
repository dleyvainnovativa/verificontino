<?php

namespace Tests\Unit;

use App\Services\Qr\IneQrParser;
use PHPUnit\Framework\TestCase;

class IneQrParserTest extends TestCase
{
    public function test_parses_a_readable_ine_url(): void
    {
        $qr = (new IneQrParser())->parse('https://qr.ine.mx/058110665358100150547083/20160903/');

        $this->assertTrue($qr->present);
        $this->assertTrue($qr->isIneQr);
        $this->assertSame('058110665358100150547083', $qr->identifier);
        $this->assertSame('2016-09-03', $qr->emissionDate);
    }

    public function test_marks_non_ine_payload_as_present_but_not_ine(): void
    {
        $qr = (new IneQrParser())->parse('ENCRYPTED-NON-INE-PAYLOAD');

        $this->assertTrue($qr->present);
        $this->assertFalse($qr->isIneQr);
        $this->assertNull($qr->identifier);
    }

    public function test_empty_payload_is_absent(): void
    {
        $qr = (new IneQrParser())->parse(null);

        $this->assertFalse($qr->present);
        $this->assertFalse($qr->isIneQr);
    }
}
