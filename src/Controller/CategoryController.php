<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CategoryController extends AbstractController
{
    #[Route('/categories', name: 'app_category_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $categoryRepository = $em->getRepository(Category::class);
        $categories = $categoryRepository->findAll();
        
        return $this->render('category/index.html.twig', [
            'categories' => $categories,
        ]);
    }

    #[Route('/category/{slug}', name: 'app_category_show', methods: ['GET'])]
    public function show(string $slug, EntityManagerInterface $em): Response
    {
        // Récupérer la catégorie
        $categoryRepository = $em->getRepository(Category::class);
        $category = $categoryRepository->findOneBy(['slug' => $slug]);
        
        if (!$category) {
            throw $this->createNotFoundException('La catégorie n\'existe pas.');
        }
        
        // Récupérer les articles publiés de cette catégorie
        $postRepository = $em->getRepository(Post::class);
        $posts = $postRepository->findBy([
            'category' => $category,
            'published' => true
        ], ['publishedAt' => 'DESC']);
        
        // Récupérer toutes les catégories pour la sidebar
        $allCategories = $categoryRepository->findAll();
        
        return $this->render('category/show.html.twig', [
            'category' => $category,
            'posts' => $posts,
            'categories' => $allCategories, // Variable passée au template
        ]);
    }
}