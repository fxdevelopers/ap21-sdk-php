<?php

namespace PHPAP21;

/**
 * Product: the references of each COLOUR (get(['clrRefs' => 'true'])). Offline — AP21's own shape, shortened.
 */
class ProductColourReferencesTest extends \PHPUnit\Framework\TestCase
{
    private array $configBefore;

    protected function setUp(): void
    {
        $this->configBefore = Ap21SDK::$config;
        Ap21SDK::config(['ApiUrl' => 'https://ap21.example/RetailAPI/', 'ApiUser' => 'u', 'ApiPassword' => 'p', 'CountryCode' => 'AU']);
    }

    protected function tearDown(): void
    {
        Ap21SDK::$config = $this->configBefore;
    }

    private function product(string $colourReferences): string
    {
        return '<?xml version="1.0"?><Product xmlns:xsd="http://www.w3.org/2001/XMLSchema"><Id>63458</Id><Code>BMF001</Code><Name>Plaid Black Blazer</Name>'
            . '<SizeRange>Womens 4-26</SizeRange><UpdateTimeStamp>2026-12-24T10:20:06</UpdateTimeStamp>'
            . '<References Type="Array"><Reference><ReferenceTypeId>1</ReferenceTypeId><Id>26488</Id></Reference><Reference><ReferenceTypeId>1302</ReferenceTypeId><Id/></Reference></References>'
            . '<Clrs Type="Array"><Clr><Id>127110</Id><ProductId>63458</ProductId><Sequence>2</Sequence><Code>001</Code><Name>Black</Name><TypeCode>001</TypeCode><TypeName>Black</TypeName>'
            . $colourReferences
            . '<SKUs Type="Array"><SKU><Id>416876</Id><ClrId>127110</ClrId><Sequence>3</Sequence><SizeCode>8</SizeCode><OriginalPrice>129</OriginalPrice><Price>129</Price><RetailPrice>0</RetailPrice><FreeStock>0</FreeStock><Barcode>9348657516507</Barcode></SKU></SKUs>'
            . '</Clr></Clrs></Product>';
    }

    public function testTheFlagIsPartOfTheProductUrl(): void
    {
        self::assertSame(
            'https://ap21.example/RetailAPI/Products/63458?CountryCode=AU&CustomData=true&clrRefs=true',
            (new Product(63458))->generateUrl(['CustomData' => 'true', 'clrRefs' => 'true'])
        );
    }

    public function testEachColourCarriesItsOwnReferencesAndEmptyOnesAreLeftOut(): void
    {
        $product = (new Product(63458))->processResponse($this->product(
            '<References Type="Array">'
            . '<Reference><ReferenceTypeId>1603</ReferenceTypeId><Id/></Reference>'
            . '<Reference><ReferenceTypeId>1601</ReferenceTypeId><Id>26489</Id></Reference>'
            . '<Reference><ReferenceTypeId>1602</ReferenceTypeId><Id>24893</Id></Reference>'
            . '</References>'
        ), 'Product');

        self::assertSame(['001'], array_keys($product['colours']));
        self::assertSame(
            ['id' => 127110, 'code' => '001', 'name' => 'Black', 'type_code' => '001', 'type_name' => 'Black', 'sequence' => 2, 'references' => [
                1601 => ['type_id' => 1601, 'id' => 26489],
                1602 => ['type_id' => 1602, 'id' => 24893],
            ]],
            $product['colours']['001']
        );
    }

    public function testWithoutTheFlagAColourHasNoReferencesAndNothingElseChanges(): void
    {
        $product = (new Product(63458))->processResponse($this->product(''), 'Product');

        self::assertSame([], $product['colours']['001']['references']);
        // what the SDK returned before is untouched
        self::assertSame([1 => ['type_id' => 1, 'id' => 26488]], $product['references']);
        self::assertSame(416876, $product['children']['001']['9348657516507']['sku_id']);
        self::assertSame('127110', $product['children']['001']['9348657516507']['colour_id']);
        self::assertSame('BMF001', $product['code']);
    }
}
