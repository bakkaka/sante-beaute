<?php
// src/Controller/PostController.php
namespace App\Controller\Admin;

use App\Entity\Post;
use App\Form\PostType;
use App\Service\CloudinaryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;


#[Route('/admin/post')]
#[IsGranted('ROLE_ADMIN')]
class PostAdminController extends AbstractController
{
    private $cloudinaryService;
    private $entityManager;

    public function __construct(CloudinaryService $cloudinaryService, EntityManagerInterface $entityManager)
    {
        $this->cloudinaryService = $cloudinaryService;
        $this->entityManager = $entityManager;
    }

   #[Route('/admin/post/new', name: 'admin_post_new')]
public function new(Request $request, EntityManagerInterface $entityManager): Response
{
    $post = new Post();
    $form = $this->createForm(PostType::class, $post);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        // --- Récupérer les fichiers du formulaire pour chaque PostImage ---
        foreach ($post->getImages() as $key => $image) {
            $formFile = $form->get('images')->get($key)->get('file')->getData();
            $image->setFile($formFile);
        }

        $images = $post->getImages();
        $hasValidImages = false;

        foreach ($images as $image) {
            $file = $image->getFile();

            if ($file) {
                $result = $this->cloudinaryService->upload($file->getPathname(), 'posts');

                if (isset($result['secure_url']) && $result['secure_url']) {
                    $image->setImageUrl($result['secure_url']);
                    $image->setPublicId($result['public_id']);
                    $hasValidImages = true;
                } else {
                    $post->removeImage($image);
                    $this->addFlash('error', 'Erreur lors de l\'upload d\'une image.');
                }
            } else {
                $post->removeImage($image);
            }
        }

        if ($hasValidImages || $post->getImages()->isEmpty()) {
            $entityManager->persist($post);
            $entityManager->flush();

            $this->addFlash('success', 'Article créé avec succès !');
            return $this->redirectToRoute('admin_post_index');
        } else {
            $this->addFlash('error', 'Aucune image valide n\'a été uploadée.');
        }
    }

    return $this->render('admin/post/new.html.twig', [
        'form' => $form->createView(),
    ]);
}

    #[Route('/post/{id}/edit', name: 'app_post_edit')]
    public function edit(Request $request, Post $post): Response
    {
        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Traitement des nouvelles images
            $images = $post->getImages();
            $validImagesCount = 0;
            
            foreach ($images as $image) {
                // Si l'image a un fichier mais pas encore d'URL, c'est une nouvelle image
                if ($image->getFile() && !$image->getImageUrl()) {
                    $result = $this->cloudinaryService->upload($image->getFile());
                    
                    if ($result['success'] && $result['url']) {
                        $image->setImageUrl($result['url']);
                        $image->setPublicId($result['public_id']);
                        $validImagesCount++;
                    } else {
                        $post->removeImage($image);
                        $this->addFlash('warning', 'Une nouvelle image n\'a pas pu être uploadée.');
                    }
                } else if ($image->getImageUrl()) {
                    $validImagesCount++; // Compter les images existantes
                }
            }

            // Mettre à jour la date de modification
            $post->setUpdatedAt(new \DateTime());

            if ($validImagesCount > 0 || $images->count() === 0) {
                $this->entityManager->flush();
                $this->addFlash('success', 'Article modifié avec succès!');
                return $this->redirectToRoute('post_show', ['id' => $post->getId()]);
            } else {
                $this->addFlash('error', 'Aucune image valide. Veuillez ajouter au moins une image valide.');
            }
        }

        return $this->render('post/edit.html.twig', [
            'form' => $form->createView(),
            'post' => $post,
        ]);
    }

    #[Route('post/{id}', name: 'admin_post_show', methods: ['GET'])]
    public function show(Post $post): Response
    {
        return $this->render('admin/post/show.html.twig', [
            'post' => $post,
        ]);
    }

    
    #[Route('/{id}', name: 'admin_post_delete', methods: ['POST'])]
    public function delete(
        Request $request, 
        Post $post, 
        EntityManagerInterface $entityManager,
        CloudinaryService $cloudinaryService
    ): Response {
        if ($this->isCsrfTokenValid('delete'.$post->getId(), $request->request->get('_token'))) {

            // Supprimer les images associées de Cloudinary
            foreach ($post->getImages() as $image) {
                if ($image->getPublicId()) {
                    $cloudinaryService->deleteImage($image->getPublicId());
                }
            }

            $entityManager->remove($post);
            $entityManager->flush();
            
            $this->addFlash('success', 'Article supprimé avec succès.');
        }

        return $this->redirectToRoute('admin_post_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/translation/add', name: 'admin_post_translation_add', methods: ['GET', 'POST'])]
    public function addTranslation(Request $request, Post $post, EntityManagerInterface $entityManager): Response
    {
        $translation = new PostTranslation();
        $translation->setPost($post);

        $form = $this->createForm(PostTranslationType::class, $translation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $existingTranslation = null;
            foreach ($post->getTranslations() as $postTranslation) {
                if ($postTranslation->getLocale() === $translation->getLocale()) {
                    $existingTranslation = $postTranslation;
                    break;
                }
            }

            if ($existingTranslation) {
                $existingTranslation->setTitle($translation->getTitle());
                $existingTranslation->setSlug($translation->getSlug());
                $existingTranslation->setDescription($translation->getDescription());
                $existingTranslation->setContent($translation->getContent());
                $entityManager->flush();
                $this->addFlash('success', 'Traduction mise à jour avec succès.');
            } else {
                $entityManager->persist($translation);
                $entityManager->flush();
                $this->addFlash('success', 'Traduction ajoutée avec succès.');
            }

            return $this->redirectToRoute('admin_post_show', ['id' => $post->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/post/add_translation.html.twig', [
            'post' => $post,
            'form' => $form,
        ]);
    }
    
    #[Route('/translation/{id}/edit', name: 'admin_post_translation_edit', methods: ['GET', 'POST'])]
    public function editTranslation(Request $request, PostTranslation $translation, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(PostTranslationType::class, $translation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            
            $this->addFlash('success', 'Traduction modifiée avec succès.');
            return $this->redirectToRoute('admin_post_show', ['id' => $translation->getPost()->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/post/edit_translation.html.twig', [
            'translation' => $translation,
            'form' => $form,
        ]);
    }
    
    #[Route('/translation/{id}', name: 'admin_post_translation_delete', methods: ['POST'])]
    public function deleteTranslation(Request $request, PostTranslation $translation, EntityManagerInterface $entityManager): Response
    {
        $postId = $translation->getPost()->getId();
        
        if ($this->isCsrfTokenValid('delete'.$translation->getId(), $request->request->get('_token'))) {
            $entityManager->remove($translation);
            $entityManager->flush();
            
            $this->addFlash('success', 'Traduction supprimée avec succès.');
        }

        return $this->redirectToRoute('admin_post_show', ['id' => $postId], Response::HTTP_SEE_OTHER);
    }
}
