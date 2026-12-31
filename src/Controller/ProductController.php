<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProductController extends AbstractController
{
    #[Route('/products', name: 'products_index')]
    public function index(Request $request, ProductRepository $productRepository, CategoryRepository $categoryRepository): Response
    {
        // Get all categories for the filter
        $categories = $categoryRepository->findAll();

        // Get filter parameters from request
        $searchQuery = $request->query->get('search', '');
        $categoryId = $request->query->get('category', '');
        $minPrice = $request->query->get('min_price', 0);
        $maxPrice = $request->query->get('max_price', 5000);
        $inStockOnly = $request->query->get('in_stock', false);
        $sortBy = $request->query->get('sort', 'newest');

        // Start with query builder
        $qb = $productRepository->createQueryBuilder('p')
            ->leftJoin('p.category', 'c');

        // Apply search filter
        if (!empty($searchQuery)) {
            $qb->andWhere('p.name LIKE :search OR p.description LIKE :search')
               ->setParameter('search', '%' . $searchQuery . '%');
        }

        // Apply category filter
        if (!empty($categoryId)) {
            $qb->andWhere('p.category = :category')
               ->setParameter('category', $categoryId);
        }

        // Apply price range filter
        if ($minPrice > 0) {
            $qb->andWhere('p.price >= :minPrice')
               ->setParameter('minPrice', $minPrice);
        }

        if ($maxPrice < 5000) {
            $qb->andWhere('p.price <= :maxPrice')
               ->setParameter('maxPrice', $maxPrice);
        }

        // Apply in stock filter
        if ($inStockOnly) {
            $qb->andWhere('p.stock > 0');
        }

        // Apply sorting
        switch ($sortBy) {
            case 'price_low':
                $qb->orderBy('p.price', 'ASC');
                break;
            case 'price_high':
                $qb->orderBy('p.price', 'DESC');
                break;
            case 'name_asc':
                $qb->orderBy('p.name', 'ASC');
                break;
            case 'name_desc':
                $qb->orderBy('p.name', 'DESC');
                break;
            case 'newest':
            default:
                $qb->orderBy('p.createdAt', 'DESC');
                break;
        }

        $products = $qb->getQuery()->getResult();

        return $this->render('products/index.html.twig', [
            'products' => $products,
            'categories' => $categories,
            'search_query' => $searchQuery,
            'current_category' => $categoryId,
            'current_sort' => $sortBy,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'in_stock_only' => $inStockOnly,
        ]);
    }

    #[Route('/products/{id}', name: 'product_show')]
    public function show(int $id, ProductRepository $productRepository): Response
    {
        $product = $productRepository->find($id);

        if (!$product) {
            throw $this->createNotFoundException('Product not found');
        }

        return $this->render('products/show.html.twig', [
            'product' => $product,
        ]);
    }
}
