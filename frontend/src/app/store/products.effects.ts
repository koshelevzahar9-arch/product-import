import { inject, Injectable } from '@angular/core';
import { Actions, createEffect, ofType } from '@ngrx/effects';
import { catchError, map, of, switchMap } from 'rxjs';
import { ProductService } from '../services/product.service';
import { loadProducts, loadProductsFailure, loadProductsSuccess } from './products.actions';

@Injectable()
export class ProductsEffects {
  private readonly actions$ = inject(Actions);
  private readonly products = inject(ProductService);

  load$ = createEffect(() =>
    this.actions$.pipe(
      ofType(loadProducts),
      switchMap((action) =>
        this.products.list(action).pipe(
          map((data) => loadProductsSuccess({ data })),
          catchError((err) => of(loadProductsFailure({ error: err?.error?.error || 'Не удалось загрузить товары' }))),
        ),
      ),
    ),
  );
}
