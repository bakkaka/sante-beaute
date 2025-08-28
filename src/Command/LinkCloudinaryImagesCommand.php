<?php

namespace App\Command;

use App\Entity\Post;
use App\Entity\PostImage;
use Doctrine\ORM\EntityManagerInterface;
use Cloudinary\Cloudinary;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:link-cloudinary-images',
    description: 'Lie les images Cloudinary existantes à des posts dans la BDD',
)]
class LinkCloudinaryImagesCommand extends Command
{
    private EntityManagerInterface $em;
    private Cloudinary $cloudinary;

    public function __construct(EntityManagerInterface $em, Cloudinary $cloudinary)
    {
        parent::__construct();
        $this->em = $em;
        $this->cloudinary = $cloudinary;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Récupère un post existant pour le test
        $post = $this->em->getRepository(Post::class)->find(1); // Modifier si nécessaire
        if (!$post) {
            $output->writeln('<error>Aucun post trouvé. Créez un post test avant.</error>');
            return Command::FAILURE;
        }

        // Liste les images Cloudinary dans le dossier "posts"
        $result = $this->cloudinary->adminApi()->assets([
            'type' => 'upload',
            'prefix' => 'posts/',
            'max_results' => 100
        ]);

        foreach ($result['resources'] as $asset) {
            $postImage = new PostImage();
            $postImage->setPost($post);
            $postImage->setImageUrl($asset['secure_url']);
            $postImage->setPublicId($asset['public_id']);
            $this->em->persist($postImage);
            $output->writeln("Image liée : {$asset['public_id']}");
        }

        $this->em->flush();
        $output->writeln('<info>Toutes les images ont été liées au post !</info>');

        return Command::SUCCESS;
    }
}
