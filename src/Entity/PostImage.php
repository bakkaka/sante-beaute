<?php
// src/Entity/PostImage.php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[ORM\Entity]
class PostImage
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    // ✅ Modifier pour permettre les valeurs NULL
    #[ORM\Column(length: 255, nullable: false)]
    private ?string $imageUrl = null;

    
private ?UploadedFile $file = null;

    #[ORM\Column(length: 255, nullable: false)]
    private ?string $publicId = null;

    #[ORM\ManyToOne(targetEntity: Post::class, inversedBy: 'images')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Post $post = null;

    // Propriété transitoire pour le formulaire
    

    // --- Getters & Setters ---
    public function getId(): ?int { return $this->id; }

    public function getImageUrl(): ?string { return $this->imageUrl; }
    public function setImageUrl(?string $imageUrl): self {
        $this->imageUrl = $imageUrl;
        return $this;
    }

    public function getPublicId(): ?string { return $this->publicId; }
    public function setPublicId(?string $publicId): self {
        $this->publicId = $publicId;
        return $this;
    }

    public function getPost(): ?Post { return $this->post; }
    public function setPost(?Post $post): self {
        $this->post = $post;
        return $this;
    }

   public function getFile(): ?UploadedFile
{
    return $this->file;
}

public function setFile(?UploadedFile $file): self
{
    $this->file = $file;
    return $this;
}
}