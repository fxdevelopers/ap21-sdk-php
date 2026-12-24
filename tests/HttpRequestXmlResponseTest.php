<?php

namespace PHPAP21;

use PHPAP21\Exception\ApiException;

/**
 * HttpRequestXml::processResponse — what counts as a reply and what as an error. Offline.
 */
class HttpRequestXmlResponseTest extends \PHPUnit\Framework\TestCase
{
    private function process(string $response)
    {
        $method = new \ReflectionMethod(HttpRequestXml::class, 'processResponse');
        $method->setAccessible(true);

        return $method->invoke(null, $response);
    }

    public function testAnEmptyListIsAReplyNotInvalidXml(): void
    {
        $xml = $this->process('<?xml version="1.0"?><ProductNoteTypes xmlns:xsd="http://www.w3.org/2001/XMLSchema"/>');

        self::assertSame('ProductNoteTypes', $xml->getName());
        self::assertCount(0, $xml->children());
    }

    public function testAnHtmlDocumentInsideAnElementIsNotAnErrorPage(): void
    {
        $note = htmlspecialchars('<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "x.dtd"><html><head><title></title></head><body><p>woven</p></body></html>', ENT_XML1);
        $xml = $this->process('<?xml version="1.0"?><ProductNoteTypes><ProductNoteType><Code>GarmentRule</Code><Note>' . $note . '</Note></ProductNoteType></ProductNoteTypes>');

        self::assertSame('GarmentRule', (string) $xml->ProductNoteType->Code);
    }

    public function testAnHtmlErrorPageIsStillAnApiError(): void
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('403 - Forbidden');
        $this->process('<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><title>403 - Forbidden</title></head><body><p>denied</p></body></html>');
    }

    public function testAnAp21ErrorDocumentIsStillAnApiError(): void
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('5008 - No data found');
        $this->process('<?xml version="1.0"?><Ap21Error><ErrorCode>5008</ErrorCode><Description>No data found</Description></Ap21Error>');
    }

    public function testSomethingThatIsNotXmlIsStillRefused(): void
    {
        $this->expectExceptionMessage('invalid xml!');
        $this->process('not xml at all');
    }
}
