<?php declare(strict_types=1);

namespace LokiCheckout\No\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Magento\Directory\Model\Country\Postcode\Config;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class NorwegianPostcodePropertyTest extends TestCase
{
    use TestTrait;

    public function testNorwegianPatternRequiresFourDigits(): void
    {
        $file = (new ReflectionClass(Config::class))->getFileName();
        self::assertIsString($file);
        $xml = simplexml_load_file(dirname($file, 4) . '/etc/zip_codes.xml');
        self::assertInstanceOf(\SimpleXMLElement::class, $xml);
        $patterns = $xml->xpath('//zip[@countryCode="NO"]/codes/code[@active="true"]');
        self::assertIsArray($patterns);
        self::assertCount(1, $patterns);
        $pattern = '/' . $patterns[0] . '/';

        $this->forAll(Generators::choose(0, 9999))->then(function (int $number) use ($pattern): void {
            $postcode = sprintf('%04d', $number);
            self::assertMatchesRegularExpression($pattern, $postcode);
            self::assertDoesNotMatchRegularExpression($pattern, substr($postcode, 1));
            self::assertDoesNotMatchRegularExpression($pattern, $postcode . '0');
        });
    }
}
