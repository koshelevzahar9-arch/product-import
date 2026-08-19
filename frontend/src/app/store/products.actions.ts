import { createAction, props } from '@ngrx/store';
import { ProductPage } from '../models/product.model';

export const loadProducts = createAction(
  '[Products] Load',
  props<{ page: number; limit: number; name: string; priceMin: number | null; priceMax: number | null }>(),
);
export const loadProductsSuccess = createAction('[Products] Load Success', props<{ data: ProductPage }>());
export const loadProductsFailure = createAction('[Products] Load Failure', props<{ error: string }>());
