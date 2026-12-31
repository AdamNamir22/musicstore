<?php

namespace App\Controller\Admin;

use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use App\Entity\Order;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminDashboardController extends AbstractController
{
    #[Route('/', name: 'admin_dashboard')]
    public function index(
        OrderRepository $orderRepository,
        ProductRepository $productRepository,
        UserRepository $userRepository
    ): Response {
        $totalRevenue = $orderRepository->getTotalRevenue();
        $totalOrders = $orderRepository->count([]);
        $totalProducts = $productRepository->count([]);
        $totalUsers = $userRepository->count([]);
        $recentOrders = $orderRepository->findRecentOrders(10);
        $pendingOrders = $orderRepository->getOrderCountByStatus(Order::STATUS_PENDING);
        $processingOrders = $orderRepository->getOrderCountByStatus(Order::STATUS_PROCESSING);
        $shippedOrders = $orderRepository->getOrderCountByStatus(Order::STATUS_SHIPPED);
        $deliveredOrders = $orderRepository->getOrderCountByStatus(Order::STATUS_DELIVERED);

        return $this->render('admin/dashboard/index.html.twig', [
            'total_revenue' => $totalRevenue,
            'total_orders' => $totalOrders,
            'total_products' => $totalProducts,
            'total_users' => $totalUsers,
            'recent_orders' => $recentOrders,
            'pending_orders' => $pendingOrders,
            'processing_orders' => $processingOrders,
            'shipped_orders' => $shippedOrders,
            'delivered_orders' => $deliveredOrders,
        ]);
    }
}
