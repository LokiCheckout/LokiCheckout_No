<?php declare(strict_types=1);

namespace LokiCheckout\No\Test\Integration\Validator;

use Loki\Components\Component\ComponentRegistry;
use Loki\Components\Messages\LocalMessage;
use Loki\Components\Util\Controller\LayoutLoader;
use Loki\Components\Validator\Validator;
use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\DataObject;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[DbIsolation(true)]
#[AppArea('frontend')]
#[DataFixture(GuestCart::class, as: 'cart')]
final class NorwegianPostcodeTest extends TestCase
{
    public function testBillingPostcode(): void
    {
        $this->assertNorwegianPostcodes('loki-checkout.billing.address.postcode', 'NO', 'US');
    }

    public function testShippingPostcode(): void
    {
        $this->assertNorwegianPostcodes('loki-checkout.shipping.address.postcode', 'US', 'NO');
    }

    private function assertNorwegianPostcodes(string $blockName, string $billingCountry, string $shippingCountry): void
    {
        $fixture = $this->get(DataFixtureStorageManager::class)->getStorage()->get('cart');
        self::assertInstanceOf(DataObject::class, $fixture);
        $fixtureId = $fixture->getId();
        self::assertIsNumeric($fixtureId);
        $cartId = (int)$fixtureId;
        $cart = $this->get(CartRepositoryInterface::class)->get($cartId);
        self::assertInstanceOf(Quote::class, $cart);
        $cart->getBillingAddress()->setCountryId($billingCountry);
        $cart->getShippingAddress()->setCountryId($shippingCountry);

        $checkoutState = $this->get(CheckoutState::class);
        $checkoutState->setQuote($cart);
        $checkoutState->setQuoteId($cartId);
        $this->get(CheckoutSession::class)->replaceQuote($cart);

        $skin = $this->get(Config::class)->getSkin();
        $layout = $this->get(LayoutLoader::class)->load([
            'loki_components',
            'loki_field_components',
            'loki_checkout',
            'loki_checkout_skin_' . $skin,
        ], [], true);
        $block = $layout->getBlock($blockName);
        self::assertInstanceOf(AbstractBlock::class, $block);
        $component = $this->get(ComponentRegistry::class)->getComponentFromBlock($block);
        self::assertContains('postcode', $component->getValidators());

        $validator = $this->get(Validator::class);
        $messages = $component->getLocalMessageRegistry();
        $cases = [['1234', true], ['0150', true], ['123', false], ['12345', false], ['12AB', false]];
        foreach ($cases as [$value, $valid]) {
            $messages->clearMessages();
            self::assertSame($valid, $validator->validate($component, $value), 'Postcode: ' . $value);
            if ($valid) {
                self::assertSame([], $messages->getMessages());
            } else {
                $texts = array_map(
                    static fn (LocalMessage $message): string => $message->getText(),
                    $messages->getMessages()
                );
                self::assertStringContainsString('needs to be in the format', implode("\n", $texts));
            }
        }
    }

    /**
     * @template T of object
     * @param class-string<T> $className
     * @return T
     */
    private function get(string $className): object
    {
        $object = Bootstrap::getObjectManager()->get($className);
        self::assertInstanceOf($className, $object);

        return $object;
    }
}
