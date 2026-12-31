<?php

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use App\Service\OrderInventory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class OrderController extends AbstractController
{
    #[Route('/my-orders', name: 'orders_list')]
    #[IsGranted('ROLE_USER')]
    public function list(Request $request, OrderRepository $orderRepository): Response
    {
        $statusFilter = $request->query->get('status');

        if ($statusFilter) {
            // Filter by specific status
            $orders = $orderRepository->findBy(
                ['user' => $this->getUser(), 'status' => $statusFilter],
                ['createdAt' => 'DESC']
            );
        } else {
            // Get all orders
            $orders = $orderRepository->findBy(
                ['user' => $this->getUser()],
                ['createdAt' => 'DESC']
            );
        }

        return $this->render('orders/list.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/my-orders/{id}', name: 'order_show')]
    #[IsGranted('ROLE_USER')]
    public function show(Order $order): Response
    {
        // Make sure user can only see their own orders
        if ($order->getUser() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('orders/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/my-orders/{id}/cancel', name: 'order_cancel', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function cancel(Order $order, OrderInventory $inventory): Response
    {
        // Make sure user can only cancel their own orders
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        try {
            $inventory->changeStatus($order, Order::STATUS_CANCELLED);
            $this->addFlash('success', 'Order cancelled. Items have been returned to stock.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('orders_list');
    }
}
