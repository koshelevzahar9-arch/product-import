import { createFeature, createReducer, on } from '@ngrx/store';
import { Product } from '../models/product.model';
import { loadProducts, loadProductsFailure, loadProductsSuccess } from './products.actions';

export interface ProductsState {
  items: Product[];
  loading: boolean;
  totalPages: number;
  total: number;
  page: number;
  error: string | null;
}

const initial: ProductsState = {
  items: [],
  loading: false,
  totalPages: 1,
  total: 0,
  page: 1,
  error: null,
};

const reducer = createReducer(
  initial,
  on(loadProducts, (state) => ({ ...state, loading: true, error: null })),
  on(loadProductsSuccess, (state, { data }) => ({
    ...state,
    loading: false,
    items: data.items,
    totalPages: data.pages,
    total: data.total,
    page: data.page,
  })),
  on(loadProductsFailure, (state, { error }) => ({ ...state, loading: false, error })),
);

export const productsFeature = createFeature({
  name: 'products',
  reducer,
});

export const selectAllProducts = productsFeature.selectItems;
export const selectProductsLoading = productsFeature.selectLoading;
export const selectTotalPages = productsFeature.selectTotalPages;
