import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { Product, ProductPage } from '../models/product.model';

@Injectable({ providedIn: 'root' })
export class ProductService {
  private readonly http = inject(HttpClient);

  list(params: { page: number; limit: number; name?: string; priceMin?: number | null; priceMax?: number | null }): Observable<ProductPage> {
    let httpParams = new HttpParams().set('page', params.page).set('limit', params.limit);
    if (params.name) httpParams = httpParams.set('name', params.name);
    if (params.priceMin != null) httpParams = httpParams.set('priceMin', params.priceMin);
    if (params.priceMax != null) httpParams = httpParams.set('priceMax', params.priceMax);
    return this.http.get<ProductPage>('/api/products', { params: httpParams });
  }

  get(id: number): Observable<Product> {
    return this.http.get<Product>(`/api/products/${id}`);
  }
}
