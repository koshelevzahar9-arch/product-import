import { Routes } from '@angular/router';
import { authGuard } from './core/auth.guard';

export const routes: Routes = [
  {
    path: 'login',
    loadComponent: () => import('./pages/login/login.page').then((m) => m.LoginPage),
  },
  {
    path: '',
    canActivate: [authGuard],
    loadComponent: () => import('./layout/shell.component').then((m) => m.ShellComponent),
    children: [
      { path: '', pathMatch: 'full', redirectTo: 'products' },
      {
        path: 'import',
        loadComponent: () => import('./pages/import/import.page').then((m) => m.ImportPage),
      },
      {
        path: 'products',
        loadComponent: () => import('./pages/products/product-list.page').then((m) => m.ProductListPage),
      },
      {
        path: 'products/:id',
        loadComponent: () => import('./pages/products/product-card.page').then((m) => m.ProductCardPage),
      },
    ],
  },
  { path: '**', redirectTo: 'products' },
];
