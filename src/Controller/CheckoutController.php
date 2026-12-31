<?php

namespace App\Controller;

use App\Entity\Order;
use App\Service\OrderInventory;
use App\Service\CartService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/checkout')]
class CheckoutController extends AbstractController
{
    private const SHIPPING_FEE = 40;
    private const FREE_SHIPPING_CITIES = ['fes', 'fès', 'fez'];

    public function __construct(
        private CartService $cartService,
        private OrderInventory $inventory,
        private EntityManagerInterface $entityManager
    ) {}

    #[Route('/', name: 'checkout_index', methods: ['GET'])]
    public function index(): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        foreach ($this->cartService->validateCart() as $message) {
            $this->addFlash('warning', $message);
        }
        $cartItems = $this->cartService->getCartWithDetails();
        $total = $this->cartService->getTotal();
        $itemCount = $this->cartService->getItemCount();

        if ($itemCount === 0) {
            $this->addFlash('warning', 'Your cart is empty!');
            return $this->redirectToRoute('cart_index');
        }

        return $this->render('checkout/index.html.twig', [
            'cart_items' => $cartItems,
            'total' => $total,
            'item_count' => $itemCount,
            'user' => $this->getUser()
        ]);
    }

    #[Route('/place-order', name: 'checkout_place_order', methods: ['POST'])]
    public function placeOrder(Request $request): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $cart = $this->cartService->getCart();
        if (!$cart) {
            return $this->redirectToRoute('cart_index');
        }

        $form = $request->request;
        $name = trim((string) $form->get('shipping_name'));
        $phone = trim((string) $form->get('shipping_phone'));
        $address = trim((string) $form->get('shipping_address'));
        $city = trim((string) $form->get('shipping_city'));
        $zip = trim((string) $form->get('shipping_zip'));
        $notes = trim((string) $form->get('notes'));
        if ($name === '' || mb_strlen($name) > 255 || !preg_match('/^[0-9+() .-]{7,20}$/', $phone)
            || $address === '' || mb_strlen($address) > 500 || $city === '' || mb_strlen($city) > 100
            || mb_strlen($zip) > 20 || mb_strlen($notes) > 2000 || $form->get('payment_method') !== 'cash_on_delivery') {
            $this->addFlash('error', 'Enter a shipping name, phone, street address and city, then select cash on delivery.');

            return $this->redirectToRoute('checkout_index');
        }

        $order = (new Order())->setUser($this->getUser())->setShippingName($name)
            ->setShippingPhone($phone)->setShippingAddress($address)->setShippingCity($city)
            ->setShippingZipCode($zip)->setNotes($notes);
        $lat = $form->get('latitude');
        $lng = $form->get('longitude');
        if ($this->validCoordinates($lat, $lng)) {
            $order->setLatitude((string) $lat)->setLongitude((string) $lng);
        }

        try {
            $this->inventory->place($order, $cart, $this->calculateShippingFee($city));
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('cart_index');
        }
        $this->cartService->clearCart();

        return $this->redirectToRoute('checkout_confirmation', ['id' => $order->getId()]);
    }

    #[Route('/confirmation/{id}', name: 'checkout_confirmation')]
    public function confirmation(int $id): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $order = $this->entityManager->getRepository(Order::class)->find($id);

        if (!$order || $order->getUser() !== $this->getUser()) {
            throw $this->createNotFoundException('Order not found');
        }

        return $this->render('checkout/confirmation.html.twig', [
            'order' => $order,
            'subtotal' => $order->getSubtotal(),
            'shipping_fee' => $order->getShippingFee()
        ]);
    }

    #[Route('/reverse-geocode', name: 'checkout_reverse_geocode', methods: ['POST'])]
    public function reverseGeocode(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $lat = $data['lat'] ?? null;
        $lng = $data['lng'] ?? null;

        if (!$this->validCoordinates($lat, $lng)) {
            return new JsonResponse(['error' => 'Invalid coordinates'], 400);
        }

        try {
            $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$lat}&lon={$lng}&zoom=18&addressdetails=1";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 4);
            curl_setopt($ch, CURLOPT_USERAGENT, 'MusicStore App');

            $response = curl_exec($ch);

            $data = json_decode($response, true);

            if (isset($data['address'])) {
                return new JsonResponse([
                    'success' => true,
                    'address' => $data['display_name'] ?? '',
                    'city' => $data['address']['city'] ?? $data['address']['town'] ?? '',
                    'postcode' => $data['address']['postcode'] ?? '',
                    'country' => $data['address']['country'] ?? 'Morocco'
                ]);
            }

            return new JsonResponse(['error' => 'Address not found'], 404);

        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Please enter your address manually.'], 503);
        }
    }

    private function validCoordinates(mixed $lat, mixed $lng): bool
    {
        return is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180;
    }

    /**
     * Calculate shipping fee based on city
     * Free shipping for Fes, 40 MAD for other cities
     */
    private function calculateShippingFee(string $city): int
    {
        $cityLower = mb_strtolower(trim($city));

        foreach (self::FREE_SHIPPING_CITIES as $freeCity) {
            if ($cityLower === $freeCity) {
                return 0;
            }
        }

        return self::SHIPPING_FEE;
    }
}
