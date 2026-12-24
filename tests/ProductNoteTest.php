<?php

namespace PHPAP21;

use PHPAP21\Exception\ApiException;
use PHPAP21\Exception\SdkException;

/**
 * ProductNote: GET /ProductNotes/{productId}. Offline — the replies are AP21's own shape, shortened.
 */
class ProductNoteTest extends \PHPUnit\Framework\TestCase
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

    private function note(string $bodyHtml): string
    {
        return '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">'
            . "\n" . '<html xmlns="http://www.w3.org/1999/xhtml"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8" /><title></title>'
            . '<style type="text/css">.cs95E872D0{text-align:left}.cs1B16EEB5{font-family:Calibri;font-size:11pt}</style></head>'
            . "\n\t<body>\n\t\t" . $bodyHtml . "</body>\n</html>\n";
    }

    private function reply(array $notes): string
    {
        $xml = '<?xml version="1.0"?><ProductNoteTypes xmlns:xsd="http://www.w3.org/2001/XMLSchema" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">';
        foreach ($notes as [$code, $name, $note]) {
            $xml .= sprintf('<ProductNoteType><Code>%s</Code><Name>%s</Name><Note>%s</Note></ProductNoteType>', $code, $name, htmlspecialchars($note, ENT_XML1));
        }

        return $xml . '</ProductNoteTypes>';
    }

    public function testTheResourceIsRegisteredAndItsUrlIsTheNotesOfOneProduct(): void
    {
        $resource = (new Ap21SDK())->ProductNote(12627);

        self::assertInstanceOf(ProductNote::class, $resource);
        self::assertSame('https://ap21.example/RetailAPI/ProductNotes/12627?CountryCode=AU', $resource->generateUrl());
    }

    public function testNotesAreKeyedByTheirTypeCodeWithTheHtmlAndItsText(): void
    {
        $long = $this->note('<p class="cs95E872D0"><span class="cs1B16EEB5">A tailored blazer.</span></p><p class="cs95E872D0"><span class="cs1B16EEB5">Fully lined &amp; made to last.</span></p>');
        $notes = (new ProductNote(12627))->processResponse($this->reply([
            ['GarmentRule', 'GarmentRule', $this->note('<p class="cs95E872D0"><span class="cs1B16EEB5">woven</span></p>')],
            ['Long_Desc', 'Long Description', $long],
        ]));

        self::assertSame(['GarmentRule', 'Long_Desc'], array_keys($notes));
        self::assertSame(['code' => 'GarmentRule', 'name' => 'GarmentRule', 'text' => 'woven'], array_diff_key($notes['GarmentRule'], ['note' => 1]));
        self::assertSame('Long Description', $notes['Long_Desc']['name']);
        self::assertSame($long, $notes['Long_Desc']['note'], 'the note is passed through as AP21 sent it');
        self::assertSame("A tailored blazer.\nFully lined & made to last.", $notes['Long_Desc']['text']);
    }

    public function testAProductWithNoNotesIsAnEmptyList(): void
    {
        self::assertSame([], (new ProductNote(63458))->processResponse('<?xml version="1.0"?><ProductNoteTypes xmlns:xsd="http://www.w3.org/2001/XMLSchema"/>'));
    }

    public function testTheTextOfANoteDropsTheStyleBlockAndKeepsLineBreaks(): void
    {
        self::assertSame("one\ntwo", ProductNote::plainText($this->note('<p>one<br />two</p>')));
        self::assertSame('plain words', ProductNote::plainText("  plain words \n"));
        self::assertSame('a b', ProductNote::plainText('<style>.x{color:red}</style><span>a&nbsp; b</span>'));
        self::assertSame('', ProductNote::plainText($this->note('<p class="cs95E872D0"><span class="cs1B16EEB5"></span></p>')));
    }

    public function testAnotherRootElementIsRefused(): void
    {
        $this->expectException(ApiException::class);
        (new ProductNote(1))->processResponse('<?xml version="1.0"?><Products/>');
    }

    public function testThereIsNoCollectionAProductIdIsRequired(): void
    {
        $this->expectException(SdkException::class);
        (new ProductNote())->get();
    }
}
