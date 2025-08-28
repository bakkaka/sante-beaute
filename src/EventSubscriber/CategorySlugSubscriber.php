<?php
namespace App\EventSubscriber;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\EventSubscriber\EventSubscriberInterface;
use Doctrine\ORM\Events;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Symfony\Component\String\Slugger\SluggerInterface;

class CategorySlugSubscriber implements EventSubscriberInterface
{
    public function __construct(private SluggerInterface $slugger) {}

    public function getSubscribedEvents(): array
    {
        return [Events::prePersist, Events::preUpdate];
    }

    public function prePersist(LifecycleEventArgs $args)
    {
        $this->setSlug($args);
    }

    public function preUpdate(LifecycleEventArgs $args)
    {
        $this->setSlug($args);
    }

    private function setSlug(LifecycleEventArgs $args)
    {
        $entity = $args->getObject();

        if (!$entity instanceof Category) {
            return;
        }

        if (empty($entity->getSlug()) && !empty($entity->getName())) {
            $slug = strtolower($this->slugger->slug($entity->getName())->toString());
            $entity->setSlug($slug);
        }
    }
}
