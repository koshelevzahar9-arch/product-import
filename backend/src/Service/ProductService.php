<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Product;
use App\Entity\ProductAttribute;
use App\Entity\ProductImage;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;

final class ProductService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProductRepository $products,
        private readonly ProductImageDownloader $images,
    ) {
    }

    /**
     * @param array{
     *   externalCode: string,
     *   name: string,
     *   description: ?string,
     *   price: ?float,
     *   discount: float,
     *   attributes: array<string, string>,
     *   imageUrls: list<string>
     * } $row
     */
    public function upsert(array $row): Product
    {
        return $this->em->wrapInTransaction(function () use ($row): Product {
            $product = $this->products->findByExternalCode($row['externalCode']);
            if ($product === null) {
                $product = new Product();
                $product->setExternalCode($row['externalCode']);
                $this->products->save($product);
                $this->em->flush();
            }
            $product->setName($row['name']);
            $product->setDescription($row['description']);
            $product->setPrice(number_format((float) $row['price'], 2, '.', ''));
            $product->setDiscount(number_format($row['discount'], 2, '.', ''));
            $product->touch();
            $product->clearAttributes();
            foreach ($row['attributes'] as $key => $value) {
                $attribute = new ProductAttribute();
                $attribute->setKey($key);
                $attribute->setValue($value);
                $product->addAttribute($attribute);
            }
            if ($row['imageUrls'] !== []) {
                $downloaded = $this->images->downloadMany((int) $product->getId(), $row['imageUrls']);
                if ($downloaded !== []) {
                    $product->clearImages();
                    foreach ($downloaded as $file) {
                        $image = new ProductImage();
                        $image->setUrl($file['url']);
                        $image->setPath($file['path']);
                        $product->addImage($image);
                    }
                }
            }
            $this->em->flush();

            return $product;
        });
    }

    /** @return array{items: list<array<string, mixed>>, total: int, page: int, limit: int, pages: int} */
    public function list(string $name, ?float $priceMin, ?float $priceMax, int $page, int $limit): array
    {
        $result = $this->products->search($name, $priceMin, $priceMax, $page, $limit);
        $result['items'] = array_map(static fn (Product $item) => $item->toArray(), $result['items']);

        return $result;
    }

    public function get(int $id): ?Product
    {
        return $this->products->find($id);
    }

    /**
     * @param array{externalCode: string, name: string, description?: ?string, price: float, discount?: float} $data
     */
    public function create(array $data): Product
    {
        if ($this->products->findByExternalCode($data['externalCode']) !== null) {
            throw new \InvalidArgumentException('Товар с таким external_code уже существует');
        }

        return $this->em->wrapInTransaction(function () use ($data): Product {
            $product = new Product();
            $this->apply($product, $data);
            $this->products->save($product);
            $this->em->flush();

            return $product;
        });
    }

    /**
     * @param array{externalCode?: string, name?: string, description?: ?string, price?: float, discount?: float} $data
     */
    public function update(int $id, array $data): ?Product
    {
        $product = $this->products->find($id);
        if ($product === null) {
            return null;
        }
        if (isset($data['externalCode'])) {
            $existing = $this->products->findByExternalCode($data['externalCode']);
            if ($existing !== null && $existing->getId() !== $id) {
                throw new \InvalidArgumentException('Товар с таким external_code уже существует');
            }
        }

        return $this->em->wrapInTransaction(function () use ($product, $data): Product {
            $this->apply($product, $data);
            $this->em->flush();

            return $product;
        });
    }

    public function delete(int $id): bool
    {
        $product = $this->products->find($id);
        if ($product === null) {
            return false;
        }
        $this->products->remove($product);
        $this->em->flush();

        return true;
    }

    /**
     * @param array{externalCode?: string, name?: string, description?: ?string, price?: float, discount?: float} $data
     */
    private function apply(Product $product, array $data): void
    {
        if (isset($data['externalCode'])) {
            $product->setExternalCode($data['externalCode']);
        }
        if (isset($data['name'])) {
            $product->setName($data['name']);
        }
        if (array_key_exists('description', $data)) {
            $product->setDescription($data['description']);
        }
        if (isset($data['price'])) {
            $product->setPrice(number_format((float) $data['price'], 2, '.', ''));
        }
        if (isset($data['discount'])) {
            $product->setDiscount(number_format((float) $data['discount'], 2, '.', ''));
        }
        $product->touch();
    }
}
