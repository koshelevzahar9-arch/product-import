<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'product_images')]
class ProductImage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'images')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Product $product = null;

    #[ORM\Column(length: 1000)]
    private string $url = '';

    #[ORM\Column(length: 500)]
    private string $path = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        if ($this->product === null) {
            throw new \RuntimeException('Image is not attached to a product');
        }

        return $this->product;
    }

    public function setProduct(Product $product): void
    {
        $this->product = $product;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function setUrl(string $url): void
    {
        $this->url = $url;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function setPath(string $path): void
    {
        $this->path = $path;
    }

    /** @return array{id: ?int, url: string, path: string} */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'path' => $this->path,
        ];
    }
}
