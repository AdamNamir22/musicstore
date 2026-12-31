<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository
    ): Response {
        // Get all categories with their product counts
        $categories = $categoryRepository->findAll();

        // Get featured products
        $featuredProducts = $productRepository->findFeatured();

        return $this->render('home/index.html.twig', [
            'categories' => $categories,
            'featured_products' => $featuredProducts,
        ]);
    }

    #[Route('/search', name: 'app_search')]
    public function search(
        Request $request,
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $searchQuery = $request->query->get('q', '');
        $products = [];

        if (!empty($searchQuery)) {
            $products = $productRepository->search($searchQuery);
        }

        return $this->render('search/results.html.twig', [
            'products' => $products,
            'search_query' => $searchQuery,
            'categories' => $categoryRepository->findAll(),
            'current_sort' => 'newest',
            'current_category' => '',
            'in_stock_only' => false,
        ]);
    }
}
