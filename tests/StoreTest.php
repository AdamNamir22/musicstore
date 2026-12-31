<?php

namespace App\Tests;

use App\DataFixtures\AppFixtures;
use App\Entity\Order;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class StoreTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private int $id;
    private string $token;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->client->catchExceptions(false);
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('pdo_sqlite', $this->em->getConnection()->getParams()['driver']);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());
        static::getContainer()->get(AppFixtures::class)->load($this->em);
        $this->id = $this->em->getRepository(Product::class)->findOneBy(['slug' => 'fender-stratocaster-electric-guitar'])->getId();
        $this->loadToken();
    }

    private function loadToken(): void
    {
        $page = $this->client->request('GET', '/products/'.$this->id);
        self::assertResponseIsSuccessful();
        $this->token = $page->filter('#addToCartForm input[name="_token"]')->attr('value');
    }

    private function login(bool $admin = false): void
    {
        $page = $this->client->request('GET', '/login');
        $this->client->submit($page->filter('form')->form([
            '_username' => $admin ? 'admin@music.test' : 'customer@music.test',
            '_password' => $admin ? 'DemoAdmin!42' : 'DemoShop!42',
        ]));
        self::assertResponseRedirects();
        $this->loadToken();
        self::assertSelectorExists('a[href*="/logout"]');
    }

    private function post(string $path, array $fields = []): void
    {
        $this->client->request('POST', $path, $fields + ['_token' => $this->token]);
    }

    private function cart(string $operation, int $quantity, int $expected = 200): array
    {
        $this->client->xmlHttpRequest('POST', '/cart/'.$operation.'/'.$this->id, ['quantity' => $quantity, '_token' => $this->token]);
        self::assertResponseStatusCodeSame($expected);

        return json_decode($this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function checkout(string $city): Order
    {
        $this->cart('add', 2);
        $this->client->request('GET', '/checkout/');
        self::assertResponseIsSuccessful();
        $this->post('/checkout/place-order', [
            'shipping_name' => 'Demo Customer', 'shipping_address' => '12 Demo Street',
            'shipping_city' => $city, 'shipping_phone' => '0600000000', 'payment_method' => 'cash_on_delivery',
        ]);
        $order = $this->em->getRepository(Order::class)->findOneBy([]);
        self::assertNotNull($order);
        self::assertResponseRedirects('/checkout/confirmation/'.$order->getId());
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString($order->getOrderNumber(), $this->client->getResponse()->getContent());

        return $order;
    }

    private function stock(): int
    {
        $this->em->clear();

        return $this->em->find(Product::class, $this->id)->getStock();
    }

    public function testCatalogAndSearch(): void
    {
        self::assertSame(21, $this->em->getRepository(Product::class)->count([]));
        foreach (['/', '/register', '/categories/', '/categories/1', '/search?q=Fender', '/cart/', '/products?search=Fender&in_stock=1'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
            self::assertSelectorExists('main');
            if ($url === '/categories/') {
                self::assertSelectorCount(7, '.collection-link');
                self::assertSelectorExists('a[href="/categories/1"]');
            }
            if (in_array($url, ['/categories/1', '/search?q=Fender', '/products?search=Fender&in_stock=1'], true)) {
                self::assertStringContainsString('Fender Stratocaster', $this->client->getResponse()->getContent());
                self::assertSelectorNotExists('a[href="/products/4"]');
            }
        }
    }

    public function testCartReturnsLineTotalsAndEnforcesCombinedStock(): void
    {
        self::assertSame(2, $this->cart('add', 2)['cart_count']);
        self::assertSame(2, $this->cart('add', 14, 400)['cart_count']);
        self::assertFalse($this->cart('add', -1, 400)['success']);
        $line = $this->cart('update', 3)['cart_data']['items'][0];
        self::assertSame($this->id, $line['product']['id']);
        self::assertSame(2699.97, $line['subtotal']);
        self::assertSame(0, $this->cart('remove', 1)['cart_count']);
    }

    public function testCustomerOrderAndRefundOfStock(): void
    {
        $this->login();
        $order = $this->checkout('Fès');
        self::assertSame(1799.98, (float) $order->getTotalAmount());
        self::assertSame(13, $this->stock());
        $this->client->request('GET', '/cart/count');
        self::assertSame('{"count":0}', $this->client->getResponse()->getContent());
        foreach (['/my-orders', '/my-orders/'.$order->getId()] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
        }
        $this->post('/my-orders/'.$order->getId().'/cancel');
        self::assertResponseRedirects('/my-orders');
        self::assertSame(15, $this->stock());
        $this->post('/my-orders/'.$order->getId().'/cancel');
        self::assertSame(15, $this->stock());
    }

    public function testAdminDashboardAndOrderStatus(): void
    {
        $this->login(true);
        $order = $this->checkout('Rabat');
        self::assertSame(1839.98, (float) $order->getTotalAmount());
        foreach (['/admin/', '/admin/products/', '/admin/products/new', '/admin/products/1/edit',
            '/admin/users/', '/admin/users/2', '/admin/settings/', '/admin/orders/', '/admin/orders/'.$order->getId()] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
        }
        foreach (['processing', 'cancelled'] as $status) {
            $this->post('/admin/orders/'.$order->getId().'/status', ['status' => $status]);
            self::assertResponseRedirects();
            self::assertSame($status, $this->em->find(Order::class, $order->getId())->getStatus());
        }
        self::assertSame(15, $this->stock());
    }

    public function testAccessControlsAndInvalidCheckout(): void
    {
        $this->login();
        $this->client->catchExceptions(true);
        $this->client->request('GET', '/admin/');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/cart/add/'.$this->id);
        self::assertResponseStatusCodeSame(403);
        $this->cart('add', 1);
        $this->post('/checkout/place-order', ['payment_method' => 'credit_card']);
        self::assertResponseRedirects('/checkout/');
        self::assertSame(0, $this->em->getRepository(Order::class)->count([]));
        self::assertSame(15, $this->stock());
    }

    public function testRegistrationAndPrivateOrders(): void
    {
        $this->login();
        $order = $this->checkout('Fes');
        $this->client->click($this->client->getCrawler()->filter('a[href*="/logout"]')->first()->link());
        $registration = $this->client->request('GET', '/register');
        $this->client->submit($registration->filter('form')->form([
            'registration_form[fullName]' => 'Another Customer',
            'registration_form[email]' => 'another@music.test',
            'registration_form[plainPassword][first]' => 'OtherDemo!42',
            'registration_form[plainPassword][second]' => 'OtherDemo!42',
        ]));
        self::assertResponseRedirects('/login');
        $other = $this->em->getRepository(User::class)->findOneBy(['email' => 'another@music.test']);
        self::assertNotNull($other);
        $this->client->loginUser($other);
        $this->client->catchExceptions(true);
        $this->client->request('GET', '/my-orders/'.$order->getId());
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/checkout/confirmation/'.$order->getId());
        self::assertResponseStatusCodeSame(404);
    }

    public function testProductEditAndPriceValidation(): void
    {
        $this->login(true);
        $path = '/admin/products/'.$this->id.'/edit';
        $fields = [
            'name' => 'Demo Guitar', 'description' => 'Edited guitar',
            'price' => '250.00', 'stock' => '8', 'category' => '1', 'keep_images' => ['0'],
        ];
        $this->post($path, $fields);
        self::assertResponseRedirects('/admin/products/');
        self::assertSame(8, $this->stock());
        $this->post($path, ['price' => '-1', 'stock' => '23'] + $fields);
        self::assertResponseRedirects($path);
        self::assertSame(8, $this->stock());
    }
}
