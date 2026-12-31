<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/products')]
#[IsGranted('ROLE_ADMIN')]
class AdminProductController extends AbstractController
{
    #[Route('/', name: 'admin_products')]
    public function index(
        Request $request,
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $categoryId = (int) $request->query->get('category', 0) ?: null;
        $sortBy = $request->query->get('sort', 'newest');
        $filterStock = $request->query->get('stock');
        $searchQuery = $request->query->get('search', '');
        $products = $productRepository->searchWithFilters($searchQuery, $categoryId, $sortBy);
        $products = array_filter($products, static fn (Product $product) => match ($filterStock) {
            'in_stock' => $product->isInStock(),
            'out_of_stock' => !$product->isInStock(),
            'low_stock' => $product->isInStock() && $product->getStock() <= 5,
            default => true,
        });

        $categories = $categoryRepository->findAll();

        return $this->render('admin/products/index.html.twig', [
            'products' => $products,
            'categories' => $categories,
            'current_category' => $categoryId,
            'current_sort' => $sortBy,
            'current_stock_filter' => $filterStock,
            'search_query' => $searchQuery,
        ]);
    }

    #[Route('/new', name: 'admin_product_new')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        CategoryRepository $categoryRepository,
        SluggerInterface $slugger
    ): Response {
        $categories = $categoryRepository->findAll();

        if ($request->isMethod('POST')) {
            return $this->save(new Product(), $request, $entityManager, $categoryRepository, $slugger);
        }

        return $this->render('admin/products/new.html.twig', [
            'categories' => $categories,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_product_edit')]
    public function edit(
        Product $product,
        Request $request,
        EntityManagerInterface $entityManager,
        CategoryRepository $categoryRepository,
        SluggerInterface $slugger
    ): Response {
        $categories = $categoryRepository->findAll();

        if ($request->isMethod('POST')) {
            return $this->save($product, $request, $entityManager, $categoryRepository, $slugger);
        }

        return $this->render('admin/products/edit.html.twig', [
            'product' => $product,
            'categories' => $categories,
        ]);
    }

    public function __construct(private readonly ValidatorInterface $validator) {}

    private function save(
        Product $product,
        Request $request,
        EntityManagerInterface $em,
        CategoryRepository $categories,
        SluggerInterface $slugger,
    ): Response {
        $form = $request->request;
        $name = trim((string) $form->get('name'));
        $description = trim((string) $form->get('description'));
        $price = (string) $form->get('price');
        $stock = filter_var($form->get('stock'), FILTER_VALIDATE_INT);
        $category = $categories->find($form->getInt('category'));
        $isNew = $product->getId() === null;
        $error = function (string $message) use ($product, $isNew): Response {
            $this->addFlash('error', $message);

            return $isNew ? $this->redirectToRoute('admin_product_new')
                : $this->redirectToRoute('admin_product_edit', ['id' => $product->getId()]);
        };
        if (!$category || $name === '' || mb_strlen($name) > 200 || $description === ''
            || !preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $price) || (float) $price <= 0
            || $stock === false || $stock < 0 || $stock > 2147483647) {
            return $error('Enter a name, description, category, positive price and non-negative stock.');
        }

        $images = array_values(array_intersect_key(
            $product->getImages() ?? [], array_flip(array_filter($form->all('keep_images'), 'is_scalar'))
        ));
        $files = $request->files->all($isNew ? 'images' : 'new_images');
        if (count($images) + count($files) < 1 || count($images) + count($files) > 10) {
            return $error('Choose between one and ten images.');
        }

        $rule = new Assert\Image(maxSize: '5Mi', mimeTypes: ['image/png', 'image/jpeg', 'image/webp']);
        foreach ($files as $file) {
            if (!$file instanceof UploadedFile || count($this->validator->validate($file, $rule)) > 0) {
                return $error('Choose a PNG, JPEG or WebP image up to 5 MiB.');
            }
        }
        foreach ($files as $file) {
            $filename = bin2hex(random_bytes(16)).'.'.$file->guessExtension();
            $file->move($this->getParameter('kernel.project_dir').'/public/uploads/products', $filename);
            $images[] = '/uploads/products/'.$filename;
        }

        $product->setName($name)->setDescription($description)->setPrice($price)->setStock($stock)
            ->setCategory($category)->setImages($images)->setFeatured($form->getBoolean('featured'));
        if ($isNew) {
            $product->setSlug($slugger->slug($name)->lower()->truncate(220).'-'.bin2hex(random_bytes(5)));
            $em->persist($product);
        } else {
            $product->setUpdatedAt(new \DateTimeImmutable());
        }
        $em->flush();
        $this->addFlash('success', $isNew ? 'Product created.' : 'Product updated.');

        return $this->redirectToRoute('admin_products');
    }

    #[Route('/{id}/delete', name: 'admin_product_delete', methods: ['POST'])]
    public function delete(
        Product $product,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$product->getOrderItems()->isEmpty()) {
            $this->addFlash('error', 'This product has an order history and cannot be deleted.');

            return $this->redirectToRoute('admin_products');
        }
        $entityManager->remove($product);
        $entityManager->flush();

        $this->addFlash('success', 'Product deleted successfully!');
        return $this->redirectToRoute('admin_products');
    }
}
