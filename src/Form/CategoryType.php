<?php

namespace App\Form;

use App\Entity\Category;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

class CategoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de la catégorie (Français)',
                'attr' => [
                    'placeholder' => 'Ex: Santé Naturelle, Soins Beauté...'
                ]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description de la catégorie',
                'required' => false,
                'attr' => [
                    'rows' => 5,
                    'placeholder' => 'Décrivez le contenu de cette catégorie (excellent pour le SEO)...'
                ],
                'help' => 'Cette description sera visible sur la page de la catégorie et dans les meta descriptions pour le référencement.'
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Category::class,
        ]);
    }
}