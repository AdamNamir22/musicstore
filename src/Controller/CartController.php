<?php

namespace App\Controller;

use App\Entity\Product;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cart')]
final class CartController extends AbstractController
{
    public function __construct(private readonly CartService $cart) {}

    #[Route('/', name: 'cart_index', methods: ['GET'])]
    public function index(): Response
    {
        foreach ($this->cart->validateCart() as $message) {
            $this->addFlash('warning', $message);
        }

        return $this->render('cart/index.html.twig', [
            'cart_items' => $this->cart->getCartWithDetails(),
            'total' => $this->cart->getTotal(),
        ]);
    }

    #[Route('/add/{id}', name: 'cart_add', methods: ['POST'])]
    public function add(Product $product, Request $request): Response
    {
        $amount = filter_var($request->request->get('quantity', 1), FILTER_VALIDATE_INT);
        $existing = $this->cart->getCart()[$product->getId()] ?? 0;
        if (!$amount || $amount < 1 || $amount > $product->getStock() - $existing) {
            return $this->respond($request, "Choose a positive quantity. Only {$product->getStock()} units are in stock, including those in your cart.", false);
        }

        $this->cart->addToCart($product->getId(), $amount);
        if ($request->request->getBoolean('buy_now')) {
            return $this->redirectToRoute('checkout_index');
        }

        return $this->respond($request, "{$product->getName()} added to cart!");
    }

    #[Route('/update/{id}', name: 'cart_update', methods: ['POST'])]
    public function update(Product $product, Request $request): Response
    {
        $quantity = filter_var($request->request->get('quantity'), FILTER_VALIDATE_INT);
        if ($quantity === false || $quantity < 0 || $quantity > $product->getStock()
            || !isset($this->cart->getCart()[$product->getId()])) {
            return $this->respond($request, 'Invalid quantity or item. Refresh your cart and try again.', false);
        }

        $this->cart->updateQuantity($product->getId(), $quantity);

        return $this->respond($request, 'Cart updated.');
    }

    #[Route('/remove/{id}', name: 'cart_remove', methods: ['POST'])]
    public function remove(Product $product, Request $request): Response
    {
        $this->cart->removeFromCart($product->getId());

        return $this->respond($request, "{$product->getName()} removed from cart.");
    }

    #[Route('/clear', name: 'cart_clear', methods: ['POST'])]
    public function clear(Request $request): Response
    {
        $this->cart->clearCart();

        return $this->respond($request, 'Cart cleared.');
    }

    #[Route('/count', name: 'cart_count', methods: ['GET'])]
    public function count(): JsonResponse
    {
        return $this->json(['count' => $this->cart->getItemCount()]);
    }

    #[Route('/items', name: 'cart_items', methods: ['GET'])]
    public function getItems(): JsonResponse
    {
        return $this->json(['success' => true] + $this->snapshot());
    }

    private function respond(Request $request, string $message, bool $success = true): Response
    {
        if (!$request->isXmlHttpRequest()) {
            $this->addFlash($success ? 'success' : 'error', $message);

            return $this->redirectToRoute('cart_index');
        }

        return $this->json([
            'success' => $success,
            'message' => $message,
            'cart_count' => $this->cart->getItemCount(),
            'cart_data' => $this->snapshot(),
        ], $success ? 200 : 400);
    }

    private function snapshot(): array
    {
        $items = [];
        foreach ($this->cart->getCartWithDetails() as $line) {
            $product = $line['product'];
            $items[] = [
                'id' => $product->getId(),
                'product' => [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'price' => (float) $product->getPrice(),
                    'image' => $product->getMainImageUrl(),
                ],
                'quantity' => $line['quantity'],
                'subtotal' => round($line['subtotal'], 2),
            ];
        }

        return [
            'items' => $items,
            'total' => round(array_sum(array_column($items, 'subtotal')), 2),
            'count' => array_sum(array_column($items, 'quantity')),
        ];
    }
}
