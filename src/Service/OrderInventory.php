<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class OrderInventory
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    /** @param array<int,int> $cart Product IDs mapped to quantities. */
    public function place(Order $order, array $cart, int $shippingFee): void
    {
        // Lock rows in a consistent order. Never trust a price from the browser.
        ksort($cart);
        $this->em->wrapInTransaction(function () use ($order, $cart, $shippingFee): void {
            $cents = $shippingFee * 100;
            foreach ($cart as $id => $quantity) {
                $product = $this->em->find(Product::class, $id, LockMode::PESSIMISTIC_WRITE);
                if (!$product || $quantity < 1 || $product->getStock() < $quantity) {
                    throw new \DomainException('Stock changed. Please review your cart before ordering.');
                }
                $line = (new OrderItem())->setProduct($product)->setQuantity($quantity)->setPrice($product->getPrice());
                $order->addOrderItem($line);
                $product->decreaseStock($quantity);
                $cents += (int) round((float) $product->getPrice() * 100) * $quantity;
            }
            if (!$cart || $cents > 9999999999) {
                throw new \DomainException('Please review the quantities in your cart.');
            }
            $order->setTotalAmount(number_format($cents / 100, 2, '.', ''));
            $this->em->persist($order);
        });
    }

    public function changeStatus(Order $order, string $status): void
    {
        $this->em->wrapInTransaction(function () use ($order, $status): void {
            $this->em->refresh($order, LockMode::PESSIMISTIC_WRITE);
            if ($order->getStatus() === $status) {
                return;
            }
            if ($order->getStatus() === Order::STATUS_CANCELLED) {
                throw new \DomainException('A cancelled order cannot be reopened.');
            }
            if ($status === Order::STATUS_CANCELLED) {
                if (!in_array($order->getStatus(), [Order::STATUS_PENDING, Order::STATUS_PROCESSING], true)) {
                    throw new \DomainException('Only pending or processing orders can be cancelled.');
                }
                foreach ($order->getOrderItems() as $line) {
                    $product = $line->getProduct();
                    $this->em->refresh($product, LockMode::PESSIMISTIC_WRITE);
                    $product->increaseStock($line->getQuantity());
                }
            }
            $order->setStatus($status);
        });
    }
}
