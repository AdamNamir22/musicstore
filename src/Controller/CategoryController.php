<?php

namespace App\Controller;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/categories')]
class CategoryController extends AbstractController
{
    #[Route('/', name: 'categories_index')]
    public function index(CategoryRepository $categoryRepository): Response
    {
        $categories = $categoryRepository->findAll();

        return $this->render('categories/index.html.twig', [
            'categories' => $categories,
        ]);
    }

    #[Route('/{id}', name: 'category_show')]
    public function show(
        Category $category,
        Request $request,
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository
    ): Response {
        $sortBy = $request->query->get('sort', 'newest');
        $searchQuery = $request->query->get('search', '');

        // If search query exists, search within this category
        if (!empty($searchQuery)) {
            $products = $productRepository->searchWithFilters($searchQuery, $category->getId(), $sortBy);
        } else {
            $products = $productRepository->findWithFilters($category->getId(), $sortBy);
        }

        return $this->render('categories/show.html.twig', [
            'category' => $category,
            'categories' => $categoryRepository->findAll(),
            'current_category' => $category->getId(),
            'in_stock_only' => false,
            'products' => $products,
            'current_sort' => $sortBy,
            'search_query' => $searchQuery,
        ]);
    }
}
