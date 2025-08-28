<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Entity\CategoryTranslation;
use App\Form\CategoryType;
use App\Form\CategoryTranslationType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/category')]
class CategoryAdminController extends AbstractController
{
    // -------------------
    // 1. LISTE DES CATEGORIES
    // -------------------
    #[Route('/', name: 'admin_category_index', methods: ['GET'])]
    public function index(CategoryRepository $categoryRepository): Response
    {
        return $this->render('admin/category/index.html.twig', [
            'categories' => $categoryRepository->findAll(),
        ]);
    }

    // -------------------
    // 2. CREER UNE NOUVELLE CATEGORIE
    // -------------------
    #[Route('/new', name: 'admin_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($category);
            $entityManager->flush();

            $this->addFlash('success', 'Catégorie créée avec succès.');
            return $this->redirectToRoute('admin_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/category/new.html.twig', [
            'category' => $category,
            'form' => $form->createView(),
        ]);
    }

    // -------------------
    // 3. AFFICHER UNE CATEGORIE PAR SLUG
    // -------------------
    #[Route('/{id}', name: 'admin_category_show', methods: ['GET'])]
    public function show(Category $category): Response
    {
        return $this->render('admin/category/show.html.twig', [
            'category' => $category,
        ]);
    }

    // -------------------
    // 4. EDITER UNE CATEGORIE PAR SLUG
    // -------------------
    #[Route('/{id}/edit', name: 'admin_category_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Catégorie modifiée avec succès.');
            return $this->redirectToRoute('admin_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/category/edit.html.twig', [
            'category' => $category,
            'form' => $form->createView(),
        ]);
    }

    // -------------------
    // 5. SUPPRIMER UNE CATEGORIE PAR SLUG
    // -------------------
    #[Route('/{slug}/delete', name: 'admin_category_delete', methods: ['POST'])]
    public function delete(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$category->getId(), $request->request->get('_token'))) {
            $entityManager->remove($category);
            $entityManager->flush();
            $this->addFlash('success', 'Catégorie supprimée avec succès.');
        }

        return $this->redirectToRoute('admin_category_index', [], Response::HTTP_SEE_OTHER);
    }

    // -------------------
    // 6. AJOUTER UNE TRADUCTION
    // -------------------
    #[Route('/{slug}/translation/add', name: 'admin_category_translation_add', methods: ['GET', 'POST'])]
    public function addTranslation(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        $translation = new CategoryTranslation();
        $translation->setCategory($category);

        $form = $this->createForm(CategoryTranslationType::class, $translation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Vérifier si traduction existante
            $existingTranslation = null;
            foreach ($category->getTranslations() as $catTranslation) {
                if ($catTranslation->getLocale() === $translation->getLocale()) {
                    $existingTranslation = $catTranslation;
                    break;
                }
            }

            if ($existingTranslation) {
                $existingTranslation->setName($translation->getName());
                $entityManager->flush();
                $this->addFlash('success', 'Traduction mise à jour avec succès.');
            } else {
                $entityManager->persist($translation);
                $entityManager->flush();
                $this->addFlash('success', 'Traduction ajoutée avec succès.');
            }

            return $this->redirectToRoute('admin_category_show', ['slug' => $category->getSlug()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/category/add_translation.html.twig', [
            'category' => $category,
            'form' => $form->createView(),
        ]);
    }

    // -------------------
    // 7. EDITER UNE TRADUCTION
    // -------------------
    #[Route('/translation/{id}/edit', name: 'admin_category_translation_edit', methods: ['GET', 'POST'])]
    public function editTranslation(Request $request, CategoryTranslation $translation, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CategoryTranslationType::class, $translation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Traduction modifiée avec succès.');
            return $this->redirectToRoute('admin_category_show', ['slug' => $translation->getCategory()->getSlug()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/category/edit_translation.html.twig', [
            'translation' => $translation,
            'form' => $form->createView(),
        ]);
    }

    // -------------------
    // 8. SUPPRIMER UNE TRADUCTION
    // -------------------
    #[Route('/translation/{id}/delete', name: 'admin_category_translation_delete', methods: ['POST'])]
    public function deleteTranslation(Request $request, CategoryTranslation $translation, EntityManagerInterface $entityManager): Response
    {
        $categorySlug = $translation->getCategory()->getSlug();

        if ($this->isCsrfTokenValid('delete'.$translation->getId(), $request->request->get('_token'))) {
            $entityManager->remove($translation);
            $entityManager->flush();
            $this->addFlash('success', 'Traduction supprimée avec succès.');
        }

        return $this->redirectToRoute('admin_category_show', ['slug' => $categorySlug], Response::HTTP_SEE_OTHER);
    }
}
