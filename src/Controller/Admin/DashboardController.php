<?php

namespace App\Controller\Admin;

use App\Entity\Post;
use App\Entity\Category;
use App\Form\PostType;
use App\Form\CategoryType;
use App\Repository\PostRepository;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    // ==================== DASHBOARD ====================
    #[Route('/dashboard', name: 'admin_dashboard')]
    public function dashboard(PostRepository $postRepository, CategoryRepository $categoryRepository): Response
    {
        $stats = [
            'total_posts' => $postRepository->count([]),
            'published_posts' => $postRepository->count(['published' => true]),
            'draft_posts' => $postRepository->count(['published' => false]),
            'total_categories' => $categoryRepository->count([]),
            'latest_posts' => $postRepository->findBy([], ['createdAt' => 'DESC'], 5),
            'latest_categories' => $categoryRepository->findBy([], ['createdAt' => 'DESC'], 5),
        ];

        return $this->render('admin/dashboard/index.html.twig', [
            'stats' => $stats,
        ]);
    }

    // ==================== ARTICLES ====================
    #[Route('/posts', name: 'admin_post_index')]
    public function posts(PostRepository $postRepository): Response
    {
        return $this->render('admin/post/index.html.twig', [
            'posts' => $postRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/post/new', name: 'admin_post_new')]
    public function newPost(Request $request, EntityManagerInterface $entityManager): Response
    {
        $post = new Post();
        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($post);
            $entityManager->flush();

            $this->addFlash('success', 'Article créé avec succès !');

            return $this->redirectToRoute('admin_post_index');
        }

        return $this->render('admin/post/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/post/{id}/edit', name: 'admin_post_edit')]
    public function editPost(Request $request, Post $post, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Article modifié avec succès !');

            return $this->redirectToRoute('admin_post_index');
        }

        return $this->render('admin/post/edit.html.twig', [
            'form' => $form->createView(),
            'post' => $post,
        ]);
    }

    #[Route('/post/{id}/delete', name: 'admin_post_delete')]
    public function deletePost(Request $request, Post $post, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$post->getId(), $request->request->get('_token'))) {
            $entityManager->remove($post);
            $entityManager->flush();

            $this->addFlash('success', 'Article supprimé avec succès !');
        }

        return $this->redirectToRoute('admin_post_index');
    }

    // ==================== CATÉGORIES ====================
    #[Route('/categories', name: 'admin_category_index')]
    public function categories(CategoryRepository $categoryRepository): Response
    {
        return $this->render('admin/category/index.html.twig', [
            'categories' => $categoryRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/category/new', name: 'admin_category_new')]
    public function newCategory(Request $request, EntityManagerInterface $entityManager): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($category);
            $entityManager->flush();

            $this->addFlash('success', 'Catégorie créée avec succès !');

            return $this->redirectToRoute('admin_category_index');
        }

        return $this->render('admin/category/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/category/{id}/edit', name: 'admin_category_edit')]
    public function editCategory(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Catégorie modifiée avec succès !');

            return $this->redirectToRoute('admin_category_index');
        }

        return $this->render('admin/category/edit.html.twig', [
            'form' => $form->createView(),
            'category' => $category,
        ]);
    }

    #[Route('/category/{id}/delete', name: 'admin_category_delete')]
    public function deleteCategory(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        // Vérifier si la catégorie contient des articles
        if ($category->getPosts()->count() > 0) {
            $this->addFlash('error', 'Impossible de supprimer cette catégorie : elle contient des articles.');
            return $this->redirectToRoute('admin_category_index');
        }

        if ($this->isCsrfTokenValid('delete'.$category->getId(), $request->request->get('_token'))) {
            $entityManager->remove($category);
            $entityManager->flush();

            $this->addFlash('success', 'Catégorie supprimée avec succès !');
        }

        return $this->redirectToRoute('admin_category_index');
    }

    // ==================== UTILITAIRES ====================
    #[Route('/stats', name: 'admin_stats')]
    public function stats(PostRepository $postRepository, CategoryRepository $categoryRepository): Response
    {
        $stats = [
            'posts_by_category' => $postRepository->countByCategory(),
            'posts_by_month' => $postRepository->countByMonth(),
        ];

        return $this->render('admin/stats.html.twig', [
            'stats' => $stats,
        ]);
    }
}