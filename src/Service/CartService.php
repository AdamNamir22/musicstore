<?php

namespace App\Service;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Symfony\Component\HttpFoundation\RequestStack;

class CartService
{
    private $requestStack;
    private $productRepository;

    public function __construct(RequestStack $requestStack, ProductRepository $productRepository)
    {
        $this->requestStack = $requestStack;
        $this->productRepository = $productRepository;
    }

    /**
     * Get the session
     */
    private function getSession()
    {
        return $this->requestStack->getSession();
    }

    /**
     * Get cart from session
     */
    public function getCart(): array
    {
        $session = $this->getSession();
        return $session->get('cart', []);
    }

    /**
     * Add product to cart
     */
    public function addToCart(int $productId, int $quantity = 1): void
    {
        $cart = $this->getCart();

        if (isset($cart[$productId])) {
            $cart[$productId] += $quantity;
        } else {
            $cart[$productId] = $quantity;
        }

        $this->getSession()->set('cart', $cart);
    }

    /**
     * Remove product from cart
     */
    public function removeFromCart(int $productId): void
    {
        $cart = $this->getCart();

        if (isset($cart[$productId])) {
            unset($cart[$productId]);
            $this->getSession()->set('cart', $cart);
        }
    }

    /**
     * Update product quantity in cart
     */
    public function updateQuantity(int $productId, int $quantity): void
    {
        $cart = $this->getCart();

        if ($quantity <= 0) {
            $this->removeFromCart($productId);
            return;
        }

        if (isset($cart[$productId])) {
            $cart[$productId] = $quantity;
            $this->getSession()->set('cart', $cart);
        }
    }

    /**
     * Clear entire cart
     */
    public function clearCart(): void
    {
        $this->getSession()->remove('cart');
    }

    /**
     * Get cart with full product details
     */
    public function getCartWithDetails(): array
    {
        $cart = $this->getCart();
        $cartWithDetails = [];

        foreach ($cart as $productId => $quantity) {
            $product = $this->productRepository->find($productId);

            if ($product) {
                $cartWithDetails[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'subtotal' => $product->getPrice() * $quantity,
                ];
            }
        }

        return $cartWithDetails;
    }

    /**
     * Get cart total
     */
    public function getTotal(): float
    {
        $cartWithDetails = $this->getCartWithDetails();
        $total = 0;

        foreach ($cartWithDetails as $item) {
            $total += $item['subtotal'];
        }

        return $total;
    }

    /**
     * Get cart item count
     */
    public function getItemCount(): int
    {
        $cart = $this->getCart();
        return array_sum($cart);
    }

    /**
     * Check if cart is empty
     */
    public function isEmpty(): bool
    {
        return empty($this->getCart());
    }

    /**
     * Validate cart items (check stock availability)
     */
    public function validateCart(): array
    {
        $cart = $this->getCart();
        $errors = [];

        foreach ($cart as $productId => $quantity) {
            $product = $this->productRepository->find($productId);

            if (!$product) {
                $errors[] = "Product with ID {$productId} no longer exists.";
                $this->removeFromCart($productId);
                continue;
            }

            if (!$product->isInStock()) {
                $errors[] = "{$product->getName()} is out of stock.";
                $this->removeFromCart($productId);
                continue;
            }

            if ($product->getStock() < $quantity) {
                $errors[] = "{$product->getName()} only has {$product->getStock()} items in stock.";
                $this->updateQuantity($productId, $product->getStock());
            }
        }

        return $errors;
    }
}
