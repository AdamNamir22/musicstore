<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use App\Service\OrderInventory;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/orders')]
#[IsGranted('ROLE_ADMIN')]
class AdminOrderController extends AbstractController
{
    #[Route('/', name: 'admin_orders')]
    public function index(
        Request $request,
        OrderRepository $orderRepository
    ): Response {
        // Get ALL orders for counting
        $allOrders = $orderRepository->findBy([], ['createdAt' => 'DESC']);

        // Get status filter
        $statusFilter = $request->query->get('status');

        if ($statusFilter) {
            // Filter by specific status for display
            $orders = $orderRepository->findBy(['status' => $statusFilter], ['createdAt' => 'DESC']);
        } else {
            // Display all orders
            $orders = $allOrders;
        }

        return $this->render('admin/orders/index.html.twig', [
            'orders' => $orders,
            'all_orders' => $allOrders, // Pass all orders for accurate counts
        ]);
    }

    #[Route('/{id}', name: 'admin_order_show')]
    public function show(Order $order): Response
    {
        return $this->render('admin/orders/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/{id}/status', name: 'admin_order_status', methods: ['POST'])]
    public function updateStatus(
        Order $order,
        Request $request,
        OrderInventory $inventory
    ): Response {
        $newStatus = $request->request->get('status');

        // Validate status
        $validStatuses = [
            Order::STATUS_PENDING,
            Order::STATUS_PROCESSING,
            Order::STATUS_SHIPPED,
            Order::STATUS_DELIVERED,
            Order::STATUS_CANCELLED,
        ];

        if (in_array($newStatus, $validStatuses)) {
            try {
                $inventory->changeStatus($order, $newStatus);
                $this->addFlash('success', 'Order status updated.');
            } catch (\DomainException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        } else {
            $this->addFlash('error', 'Invalid order status!');
        }

        return $this->redirectToRoute('admin_order_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}/delete', name: 'admin_order_delete', methods: ['POST'])]
    public function delete(
        Order $order,
        EntityManagerInterface $entityManager
    ): Response {
        if (!in_array($order->getStatus(), [Order::STATUS_CANCELLED, Order::STATUS_DELIVERED], true)) {
            $this->addFlash('error', 'Only delivered or cancelled orders can be deleted.');

            return $this->redirectToRoute('admin_orders');
        }
        $entityManager->remove($order);
        $entityManager->flush();

        $this->addFlash('success', 'Order deleted successfully!');
        return $this->redirectToRoute('admin_orders');
    }
}
