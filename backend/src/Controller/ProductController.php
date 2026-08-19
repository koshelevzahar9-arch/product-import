<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ProductService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

final class ProductController
{
    public function __construct(private readonly ProductService $products)
    {
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $q = $request->getQueryParams();
        $name = trim((string) ($q['name'] ?? ''));
        $priceMin = isset($q['priceMin']) && $q['priceMin'] !== '' ? (float) $q['priceMin'] : null;
        $priceMax = isset($q['priceMax']) && $q['priceMax'] !== '' ? (float) $q['priceMax'] : null;
        $page = (int) ($q['page'] ?? 1);
        $limit = (int) ($q['limit'] ?? 20);
        $result = $this->products->list($name, $priceMin, $priceMax, $page, $limit);

        return $this->json($result);
    }

    public function show(ServerRequestInterface $request): ResponseInterface
    {
        $product = $this->products->get((int) $request->getAttribute('id'));
        if ($product === null) {
            return $this->json(['error' => 'Not found'], 404);
        }

        return $this->json($product->toArray(true));
    }

    public function create(ServerRequestInterface $request): ResponseInterface
    {
        try {
            /** @var array{externalCode: string, name: string, description?: ?string, price: float, discount?: float} $data */
            $data = $this->payload($request, true);
            $product = $this->products->create($data);
        } catch (\InvalidArgumentException $e) {
            $code = str_contains($e->getMessage(), 'уже существует') ? 409 : 400;

            return $this->json(['error' => $e->getMessage()], $code);
        }

        return $this->json($product->toArray(true), 201);
    }

    public function update(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $product = $this->products->update((int) $request->getAttribute('id'), $this->payload($request, false));
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], 409);
        }
        if ($product === null) {
            return $this->json(['error' => 'Not found'], 404);
        }

        return $this->json($product->toArray(true));
    }

    public function delete(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->products->delete((int) $request->getAttribute('id'))) {
            return $this->json(['error' => 'Not found'], 404);
        }

        return $this->json(['ok' => true]);
    }

    /**
     * @return array{externalCode?: string, name?: string, description?: ?string, price?: float, discount?: float}
     */
    private function payload(ServerRequestInterface $request, bool $create): array
    {
        $body = (array) $request->getParsedBody();
        $data = [];
        if ($create || array_key_exists('externalCode', $body)) {
            $data['externalCode'] = trim((string) ($body['externalCode'] ?? ''));
        }
        if ($create || array_key_exists('name', $body)) {
            $data['name'] = trim((string) ($body['name'] ?? ''));
        }
        if (array_key_exists('description', $body)) {
            $desc = $body['description'];
            $data['description'] = $desc === null || $desc === '' ? null : (string) $desc;
        }
        if ($create && !array_key_exists('price', $body)) {
            throw new \InvalidArgumentException('Нужна цена');
        }
        if ($create || array_key_exists('price', $body)) {
            $data['price'] = (float) ($body['price'] ?? 0);
        }
        if (isset($data['price']) && $data['price'] < 0) {
            throw new \InvalidArgumentException('Цена не может быть отрицательной');
        }
        if (array_key_exists('discount', $body)) {
            $data['discount'] = (float) $body['discount'];
            if ($data['discount'] < 0) {
                throw new \InvalidArgumentException('Скидка не может быть отрицательной');
            }
        }
        if ($create && ($data['externalCode'] === '' || $data['name'] === '')) {
            throw new \InvalidArgumentException('Нужны externalCode и name');
        }

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, int $status = 200): ResponseInterface
    {
        $response = new Response();
        $response->getBody()->write((string) json_encode($data, JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}
