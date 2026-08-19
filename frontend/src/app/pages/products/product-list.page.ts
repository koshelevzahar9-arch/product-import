import { AsyncPipe, DecimalPipe } from '@angular/common';
import { Component, inject, OnInit } from '@angular/core';
import { FormBuilder, ReactiveFormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { Store } from '@ngrx/store';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';
import { MatTableModule } from '@angular/material/table';
import { loadProducts } from '../../store/products.actions';
import { selectAllProducts, selectProductsLoading, selectTotalPages } from '../../store/products.reducer';

@Component({
  selector: 'app-product-list',
  imports: [
    AsyncPipe,
    DecimalPipe,
    ReactiveFormsModule,
    RouterLink,
    MatButtonModule,
    MatCardModule,
    MatFormFieldModule,
    MatInputModule,
    MatProgressSpinnerModule,
    MatTableModule,
  ],
  template: `
    <div class="page">
      <mat-card>
        <mat-card-header>
          <mat-card-title>Список товаров</mat-card-title>
        </mat-card-header>
        <mat-card-content>
          <form [formGroup]="filters" (ngSubmit)="apply(1)" class="filters">
            <mat-form-field appearance="outline">
              <mat-label>Название</mat-label>
              <input matInput formControlName="name" />
            </mat-form-field>
            <mat-form-field appearance="outline">
              <mat-label>Цена от</mat-label>
              <input matInput type="number" formControlName="priceMin" />
            </mat-form-field>
            <mat-form-field appearance="outline">
              <mat-label>Цена до</mat-label>
              <input matInput type="number" formControlName="priceMax" />
            </mat-form-field>
            <button mat-raised-button color="primary" type="submit">Найти</button>
          </form>

          @if (loading$ | async) {
            <mat-spinner diameter="36"></mat-spinner>
          }

          <table mat-table [dataSource]="(products$ | async) ?? []" class="full">
            <ng-container matColumnDef="externalCode">
              <th mat-header-cell *matHeaderCellDef>Код</th>
              <td mat-cell *matCellDef="let p">{{ p.externalCode }}</td>
            </ng-container>
            <ng-container matColumnDef="name">
              <th mat-header-cell *matHeaderCellDef>Наименование</th>
              <td mat-cell *matCellDef="let p">
                <a [routerLink]="['/products', p.id]">{{ p.name }}</a>
              </td>
            </ng-container>
            <ng-container matColumnDef="price">
              <th mat-header-cell *matHeaderCellDef>Цена</th>
              <td mat-cell *matCellDef="let p">{{ p.price | number: '1.2-2' }} ₽</td>
            </ng-container>
            <ng-container matColumnDef="discount">
              <th mat-header-cell *matHeaderCellDef>Скидка, %</th>
              <td mat-cell *matCellDef="let p">{{ p.discount }}</td>
            </ng-container>
            <tr mat-header-row *matHeaderRowDef="cols"></tr>
            <tr mat-row *matRowDef="let row; columns: cols"></tr>
          </table>

          <div class="pager">
            <button mat-stroked-button type="button" [disabled]="page <= 1" (click)="apply(page - 1)">Назад</button>
            <span>стр. {{ page }} / {{ (totalPages$ | async) ?? 1 }}</span>
            <button
              mat-stroked-button
              type="button"
              [disabled]="page >= ((totalPages$ | async) ?? 1)"
              (click)="apply(page + 1)"
            >
              Далее
            </button>
          </div>
        </mat-card-content>
      </mat-card>
    </div>
  `,
  styles: `
    .filters { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; margin: 16px 0; }
    .full { width: 100%; }
    .pager { display: flex; gap: 12px; align-items: center; margin-top: 16px; }
    a { color: #1b4ddb; }
  `,
})
export class ProductListPage implements OnInit {
  private readonly store = inject(Store);
  private readonly fb = inject(FormBuilder);

  readonly products$ = this.store.select(selectAllProducts);
  readonly loading$ = this.store.select(selectProductsLoading);
  readonly totalPages$ = this.store.select(selectTotalPages);
  readonly cols = ['externalCode', 'name', 'price', 'discount'];
  readonly filters = this.fb.nonNullable.group({
    name: [''],
    priceMin: [''],
    priceMax: [''],
  });
  page = 1;
  readonly limit = 10;

  ngOnInit(): void {
    this.apply(1);
  }

  apply(page: number): void {
    this.page = page;
    const value = this.filters.getRawValue();
    this.store.dispatch(
      loadProducts({
        page,
        limit: this.limit,
        name: value.name,
        priceMin: value.priceMin === '' ? null : Number(value.priceMin),
        priceMax: value.priceMax === '' ? null : Number(value.priceMax),
      }),
    );
  }
}
