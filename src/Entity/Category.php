<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post as ApiPost;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ApiResource(
    operations: [new Get(), new GetCollection(), new ApiPost(), new Put(), new Delete()],
    filters: [SearchFilter::class, OrderFilter::class]
)]
class Category
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private ?string $name = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255, unique: true)]
    private ?string $slug = null;

    // AJOUTEZ CES DEUX PROPRIÉTÉS
    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\OneToMany(mappedBy: 'category', targetEntity: Post::class, orphanRemoval: true)]
    private Collection $posts;

    #[ORM\OneToMany(mappedBy: 'category', targetEntity: CategoryTranslation::class, orphanRemoval: true, cascade: ["persist", "remove"])]
    private Collection $translations;

    public function __construct()
    {
        $this->posts = new ArrayCollection();
        $this->translations = new ArrayCollection();
        $this->createdAt = new \DateTime(); // Initialisation automatique
    }

    // --- Getters & Setters ---
    public function getId(): ?int { return $this->id; }

    public function getName(): ?string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    
    public function getDescription(): ?string { 
        return $this->description; 
    }
    
    public function setDescription(?string $description): self { 
        $this->description = $description; 
        return $this; 
    }

    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(?string $slug): self { $this->slug = $slug; return $this; }

    // AJOUTEZ CES GETTERS ET SETTERS
    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    /** @return Collection<int, Post> */
    public function getPosts(): Collection { return $this->posts; }
    public function addPost(Post $post): self {
        if (!$this->posts->contains($post)) { $this->posts[] = $post; $post->setCategory($this); }
        return $this;
    }
    public function removePost(Post $post): self {
        if ($this->posts->removeElement($post) && $post->getCategory() === $this) { $post->setCategory(null); }
        return $this;
    }

    /** @return Collection<int, CategoryTranslation> */
    public function getTranslations(): Collection { return $this->translations; }
    public function addTranslation(CategoryTranslation $translation): self {
        if (!$this->translations->contains($translation)) {
            $this->translations[] = $translation;
            $translation->setCategory($this);
        }
        return $this;
    }
    public function removeTranslation(CategoryTranslation $translation): self {
        if ($this->translations->removeElement($translation) && $translation->getCategory() === $this) {
            $translation->setCategory(null);
        }
        return $this;
    }

    public function __toString(): string { return $this->name ?? ''; }
}
