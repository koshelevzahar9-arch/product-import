-- Catalog schema (PostgreSQL). Applied automatically via `php bin/console doctrine:schema:update` on container start.

CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    external_code VARCHAR(190) NOT NULL UNIQUE,
    name VARCHAR(500) NOT NULL,
    description TEXT NULL,
    price NUMERIC(12, 2) NOT NULL,
    discount NUMERIC(8, 2) NOT NULL,
    updated_at TIMESTAMP NOT NULL
);

CREATE TABLE IF NOT EXISTS product_attributes (
    id SERIAL PRIMARY KEY,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    key VARCHAR(190) NOT NULL,
    value TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS product_images (
    id SERIAL PRIMARY KEY,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    url VARCHAR(1000) NOT NULL,
    path VARCHAR(500) NOT NULL
);
