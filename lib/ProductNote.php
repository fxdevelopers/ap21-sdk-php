<?php
/**
 * class ProductNote
 *
 * The notes of ONE product: GET /ProductNotes/{productId}?CountryCode=AU
 *
 *     $notes = $ap21->ProductNote($productId)->get();
 *     // ['Long_Desc' => ['code' => 'Long_Desc', 'name' => 'Long Description', 'note' => '<!DOCTYPE html …', 'text' => '…'], …]
 *
 * AP21 answers this endpoint ONLY when the request names a payload version — without the Accept header it is a
 * 404 with an empty body — so get() always sends one. A product with no notes is an empty list. There is no
 * collection endpoint: a product id is required.
 */

namespace PHPAP21;

use PHPAP21\Exception\ApiException;
use PHPAP21\Exception\SdkException;
use SimpleXMLElement;

class ProductNote extends HTTPXMLResource
{
    /** The root element of the reply: a list of <ProductNoteType> (one per note type the product has a note for). */
    public const DATA_KEY = 'ProductNoteTypes';

    /** The payload version sent with every request (2.0 and 4.0 both answer; none = 404). */
    public const PAYLOAD_VERSION = 'version_2.0';

    protected $resourceKey = 'ProductNote';

    public $countEnabled = false;

    public $readOnly = true;

    /**
     * @param array       $urlParams
     * @param string|null $url
     * @param string|null $dataKey
     *
     * @throws SdkException when no product id was given
     * @throws ApiException when the reply is not a list of notes
     *
     * @return array<string, array{code: string, name: string, note: string, text: string}> keyed by note type code
     */
    public function get($urlParams = array(), $url = null, $dataKey = null)
    {
        if (!$this->id && !$url) {
            throw new SdkException('ProductNote needs a product id: $ap21->ProductNote($productId)->get().');
        }
        $this->httpHeaders['Accept'] = self::PAYLOAD_VERSION;

        return parent::get($urlParams, $url, $dataKey ?: self::DATA_KEY);
    }

    /**
     * @param SimpleXMLElement|string $xml
     * @param string|null             $dataKey
     *
     * @return array<string, array{code: string, name: string, note: string, text: string}>
     */
    public function processResponse($xml, $dataKey = null)
    {
        if (is_string($xml)) {
            $xml = simplexml_load_string($xml);
        }
        if (!$xml instanceof SimpleXMLElement) {
            throw new ApiException('Failed to parse XML response.', CurlRequest::$lastHttpCode);
        }
        if (strcasecmp(self::DATA_KEY, $xml->getName()) !== 0) {
            throw new ApiException(sprintf('invalid response %s! expecting %s', $xml->getName(), self::DATA_KEY));
        }

        $notes = [];
        foreach ($xml->children() as $noteType) {
            $code = (string) $noteType->Code;
            $note = (string) $noteType->Note;
            $notes[$code] = [
                'code' => $code,
                'name' => (string) $noteType->Name,
                'note' => $note,
                'text' => self::plainText($note),
            ];
        }

        return $notes;
    }

    /**
     * The words of a note. AP21 stores a note as a whole XHTML document (doctype, a <style> block, one <p> per
     * line); this is its body as plain text, one line per paragraph or line break. A note that is not HTML is
     * returned trimmed.
     */
    public static function plainText(string $note): string
    {
        $html = $note;
        if (preg_match('/<body[^>]*>(.*)<\/body>/is', $html, $body)) {
            $html = $body[1];
        } else {
            $html = preg_replace('/<(style|script|head)\b[^>]*>.*?<\/\1>/is', '', $html);
        }
        $html = preg_replace('/<br\s*\/?>|<\/(p|div|li|h[1-6]|tr)>/i', "\n", (string) $html);
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = array_map(static fn (string $line): string => trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $line)), explode("\n", $text));

        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
    }
}
