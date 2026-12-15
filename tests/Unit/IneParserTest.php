<?php

namespace Tests\Unit;

use App\Services\Ocr\IneParser;
use PHPUnit\Framework\TestCase;

class IneParserTest extends TestCase
{
    private function sampleFront(): array
    {
        return [
            'INSTITUTO NACIONAL ELECTORAL', 'CREDENCIAL PARA VOTAR',
            'NOMBRE', 'DORANTES SANCHEZ', 'EDUARDO BRAYAN',
            'CURP PELJ900101HVZRPN01',
            'CLAVE DE ELECTOR DRSNED90011501H800',
            'ANO DE REGISTRO 2019 03', 'VIGENCIA 2029',
        ];
    }

    private function sampleBack(): array
    {
        return [
            'CIC 123456789', 'CID 031206745', 'OCR 1234567890123',
            'IDMEXDOSNRD9001151<<<<<<<<<<<<<',
            '9001151M3102168MEX<<<<<<<<<<<0',
            'DORANTES<<SANCHEZ<<EDUARDO<BR<',
        ];
    }

    public function test_extracts_the_fields_verificamex_needs(): void
    {
        $fields = (new IneParser('E'))->parse($this->sampleFront(), $this->sampleBack());

        $this->assertSame('123456789', $fields->cic);
        $this->assertSame('031206745', $fields->idCitizen);
        $this->assertSame('E', $fields->model);
        $this->assertTrue($fields->hasMinimumForValidation());
    }

    public function test_extracts_curp_clave_and_ocr(): void
    {
        $fields = (new IneParser('E'))->parse($this->sampleFront(), $this->sampleBack());

        $this->assertSame('PELJ900101HVZRPN01', $fields->curp);
        $this->assertSame('DRSNED90011501H800', $fields->claveElector);
        $this->assertSame('1234567890123', $fields->ocrCode);
        $this->assertSame('DORANTES SANCHEZ EDUARDO BRAYAN', $fields->fullName);
    }

    public function test_reports_insufficient_when_mrz_fields_missing(): void
    {
        $fields = (new IneParser('E'))->parse(['NOMBRE', 'JUAN PEREZ'], ['no readable identifiers here']);

        $this->assertFalse($fields->hasMinimumForValidation());
    }
}
