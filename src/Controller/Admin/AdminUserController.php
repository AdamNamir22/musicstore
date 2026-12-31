<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/users')]
#[IsGranted('ROLE_ADMIN')]
class AdminUserController extends AbstractController
{
    #[Route('/', name: 'admin_users')]
    public function index(Request $request, UserRepository $userRepository): Response
    {
        $search = $request->query->get('search', '');

        if ($search) {
            // Search users by name or email
            $users = $userRepository->createQueryBuilder('u')
                ->where('LOWER(u.fullName) LIKE LOWER(:search)')
                ->orWhere('LOWER(u.email) LIKE LOWER(:search)')
                ->setParameter('search', '%' . $search . '%')
                ->orderBy('u.createdAt', 'DESC')
                ->getQuery()
                ->getResult();
        } else {
            // Get all users
            $users = $userRepository->findAll();
        }

        return $this->render('admin/users/index.html.twig', [
            'users' => $users,
            'search' => $search,
        ]);
    }

    #[Route('/{id}', name: 'admin_user_show')]
    public function show(User $user): Response
    {
        return $this->render('admin/users/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}/toggle-admin', name: 'admin_user_toggle_admin', methods: ['POST'])]
    public function toggleAdmin(
        User $user,
        EntityManagerInterface $entityManager
    ): Response {
        // Don't allow users to modify their own role
        if ($user->getId() === $this->getUser()->getId()) {
            $this->addFlash('error', 'You cannot modify your own role!');
            return $this->redirectToRoute('admin_users');
        }

        $roles = $user->getRoles();

        if (in_array('ROLE_ADMIN', $roles)) {
            // Remove admin role
            $user->setRoles(['ROLE_USER']);
            $this->addFlash('success', 'Admin role removed from user!');
        } else {
            // Add admin role
            $user->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
            $this->addFlash('success', 'Admin role granted to user!');
        }

        $entityManager->flush();

        return $this->redirectToRoute('admin_users');
    }

    #[Route('/{id}/delete', name: 'admin_user_delete', methods: ['POST'])]
    public function delete(
        User $user,
        EntityManagerInterface $entityManager
    ): Response {
        // Don't allow users to delete themselves
        if ($user->getId() === $this->getUser()->getId()) {
            $this->addFlash('error', 'You cannot delete your own account!');
            return $this->redirectToRoute('admin_users');
        }

        if (!$user->getOrders()->isEmpty()) {
            $this->addFlash('error', 'This user has an order history and cannot be deleted.');

            return $this->redirectToRoute('admin_users');
        }
        $entityManager->remove($user);
        $entityManager->flush();

        $this->addFlash('success', 'User deleted successfully!');
        return $this->redirectToRoute('admin_users');
    }
}
