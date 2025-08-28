<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home_index')]
    public function index(EntityManagerInterface $em): Response
    {
        $categoryRepository = $em->getRepository(Category::class);
        $postRepository = $em->getRepository(Post::class);
        
        // Récupérer les catégories principales
        $santeCategory = $categoryRepository->findOneBy(['slug' => 'sante']);
        $beauteCategory = $categoryRepository->findOneBy(['slug' => 'beaute']);
        
        // Récupérer les derniers articles publiés
        $latestPosts = $postRepository->findBy(
            ['published' => true],
            ['publishedAt' => 'DESC'],
            6 // Limite à 6 articles
        );
        
        // Récupérer toutes les catégories pour le footer/header
        $allCategories = $categoryRepository->findAll();
        
        return $this->render('home/index.html.twig', [
            'sante_category' => $santeCategory,
            'beaute_category' => $beauteCategory,
            'latest_posts' => $latestPosts,
            'categories' => $allCategories,
        ]);
    }
}