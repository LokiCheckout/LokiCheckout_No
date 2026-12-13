<?php declare(strict_types=1);

namespace LokiCheckout\No\Test\Integration\Validator;

use LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

#[DbIsolation(true)]
#[AppArea('frontend')]
#[DataFixture(GuestCart::class, as: 'cart')]
final class NorwegianPostcodeTest extends LokiCheckoutTestCase
{
    public function testBillingPostcode(): void
    {
        $cart = $this->getCart();
        $cart->getBillingAddress()->setCountryId('NO');
        $cart->getShippingAddress()->setCountryId('US');

        $this->assertNorwegianPostcodes('loki-checkout.billing.address.postcode');
    }

    public function testShippingPostcode(): void
    {
        $cart = $this->getCart();
        $cart->getShippingAddress()->setCountryId('NO');
        $cart->getBillingAddress()->setCountryId('US');

        $this->assertNorwegianPostcodes('loki-checkout.shipping.address.postcode');
    }

    private function assertNorwegianPostcodes(string $blockName): void
    {
        $component = $this->getCheckoutComponent($blockName);
        $this->assertComponentValidators(['postcode'], $component);
        $this->assertComponentValidationCases($component, [
            ['1234', true, []],
            ['0150', true, []],
            ['123', false, ['needs to be in the format']],
            ['12345', false, ['needs to be in the format']],
            ['12AB', false, ['needs to be in the format']],
        ]);
    }
}
