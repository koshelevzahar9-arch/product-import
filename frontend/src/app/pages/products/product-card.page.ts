import { AsyncPipe, DecimalPipe } from '@angular/common';
import { Component, inject } from '@angular/core';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { interval, map, startWith, switchMap } from 'rxjs';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTableModule } from '@angular/material/table';
import { ImportService } from '../../services/import.service';
import { ProductService } from '../../services/product.service';

@Component({
  selector: 'app-product-card',
  imports: [AsyncPipe, DecimalPipe, RouterLink, MatButtonModule, MatCardModule, MatProgressBarModule, MatTableModule],
  template: `
    <div class="page">
      <a mat-button routerLink="/products">← К списку</a>
      @if (product$ | async; as product) {
        <mat-card>
          <mat-card-header>
            <mat-card-title>{{ product.name }}</mat-card-title>
            <mat-card-subtitle>{{ product.externalCode }}</mat-card-subtitle>
          </mat-card-header>
          <mat-card-content>
            <p>{{ product.description || 'Нет описания' }}</p>
            <p>
              Цена: <strong>{{ product.price | number: '1.2-2' }} ₽</strong>
              · скидка {{ product.discount }}%
            </p>
            <h3>Изображения</h3>
            <div class="card-grid">
              @for (img of product.images ?? []; track img.id) {
                <img class="product-thumb" [src]="img.path" [alt]="product.name" />
              } @empty {
                <p>Нет изображений</p>
              }
            </div>
            <h3>Доп. атрибуты</h3>
            <table mat-table [dataSource]="product.attributes ?? []" class="attr-table">
              <ng-container matColumnDef="key">
                <th mat-header-cell *matHeaderCellDef>Ключ</th>
                <td mat-cell *matCellDef="let a">{{ a.key }}</td>
              </ng-container>
              <ng-container matColumnDef="value">
                <th mat-header-cell *matHeaderCellDef>Значение</th>
                <td mat-cell *matCellDef="let a">{{ a.value }}</td>
              </ng-container>
              <tr mat-header-row *matHeaderRowDef="cols"></tr>
              <tr mat-row *matRowDef="let row; columns: cols"></tr>
            </table>
          </mat-card-content>
        </mat-card>
      }

      @if (job$ | async; as job) {
        <mat-card class="job-errors">
          <mat-card-header>
            <mat-card-title>Последний импорт</mat-card-title>
          </mat-card-header>
          <mat-card-content>
            <p>Задача #{{ job.id }} · {{ job.status }} · {{ job.filename }}</p>
            <p>Импортировано {{ job.imported }} из {{ job.processed }}, ошибок: {{ job.failed }}</p>
            @if (job.status === 'queued' || job.status === 'running') {
              <mat-progress-bar mode="indeterminate"></mat-progress-bar>
            }
            @if (job.errors.length) {
              <ul>
                @for (err of job.errors; track err.row + err.message) {
                  <li>строка {{ err.row }}: {{ err.message }}</li>
                }
              </ul>
            }
          </mat-card-content>
        </mat-card>
      }
    </div>
  `,
})
export class ProductCardPage {
  private readonly route = inject(ActivatedRoute);
  private readonly products = inject(ProductService);
  private readonly imports = inject(ImportService);

  readonly cols = ['key', 'value'];
  readonly product$ = this.route.paramMap.pipe(
    map((params) => Number(params.get('id'))),
    switchMap((id) => this.products.get(id)),
  );
  readonly job$ = interval(2000).pipe(
    startWith(0),
    switchMap(() => this.imports.latest()),
    map((res) => res.job),
  );
}
