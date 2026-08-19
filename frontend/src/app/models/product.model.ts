import { ProductAttribute } from './product-attribute.model';
import { ProductImage } from './product-image.model';

export interface Product {
  id: number;
  externalCode: string;
  name: string;
  description: string | null;
  price: number;
  discount: number;
  attributes?: ProductAttribute[];
  images?: ProductImage[];
}

export interface ProductPage {
  items: Product[];
  total: number;
  page: number;
  limit: number;
  pages: number;
}

export interface ImportJob {
  id: number;
  status: 'queued' | 'running' | 'done' | 'failed';
  filename: string;
  processed: number;
  imported: number;
  failed: number;
  errors: Array<{ row: number; message: string }>;
  createdAt: string;
}

export type { ProductAttribute } from './product-attribute.model';
export type { ProductImage } from './product-image.model';
