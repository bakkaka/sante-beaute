<?php

namespace App\Controller;

use App\Entity\Post;
use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class PostController extends AbstractController
{
    #[Route('/articles', name: 'app_post_index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $postRepository = $em->getRepository(Post::class);
        $posts = $postRepository->findBy(['published' => true], ['publishedAt' => 'DESC']);
        
        $categoryRepository = $em->getRepository(Category::class);
        $categories = $categoryRepository->findAll();
        
        return $this->render('post/index.html.twig', [
            'posts' => $posts,
            'categories' => $categories,
        ]);
    }

    #[Route('/{slug}', name: 'app_post_show', methods: ['GET'])]
    public function show(string $slug, EntityManagerInterface $em): Response
    {
        $postRepository = $em->getRepository(Post::class);
        $post = $postRepository->findOneBy(['slug' => $slug, 'published' => true]);
        
        if (!$post) {
            throw $this->createNotFoundException('L\'article n\'existe pas ou n\'est pas publié.');
        }
        
        // Articles similaires (même catégorie)
        $relatedPosts = $postRepository->findBy([
            'category' => $post->getCategory(),
            'published' => true
        ], ['publishedAt' => 'DESC'], 4);
        
        // Exclure l'article actuel des articles similaires
        $relatedPosts = array_filter($relatedPosts, function($relatedPost) use ($post) {
            return $relatedPost->getId() !== $post->getId();
        });
        
        return $this->render('post/show.html.twig', [
            'post' => $post,
            'relatedPosts' => array_slice($relatedPosts, 0, 3),
        ]);
    }
    
    
}