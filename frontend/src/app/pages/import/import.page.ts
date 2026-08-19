import { AsyncPipe } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { interval, startWith, Subject, switchMap, takeWhile } from 'rxjs';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTableModule } from '@angular/material/table';
import { ImportService } from '../../services/import.service';
import { ImportJob } from '../../models/product.model';

@Component({
  selector: 'app-import',
  imports: [AsyncPipe, MatButtonModule, MatCardModule, MatProgressBarModule, MatTableModule],
  template: `
    <div class="page">
      <mat-card>
        <mat-card-header>
          <mat-card-title>Импорт товаров</mat-card-title>
          <mat-card-subtitle>Файл .xlsx уходит в очередь и обрабатывается воркером</mat-card-subtitle>
        </mat-card-header>
        <mat-card-content>
          <form>
            <input type="file" accept=".xlsx" (change)="onFile($event)" />
            <button mat-raised-button color="primary" type="button" [disabled]="!file() || busy()" (click)="upload()">
              Загрузить в очередь
            </button>
          </form>
          @if (error()) {
            <p class="error">{{ error() }}</p>
          }
          @if (job$ | async; as job) {
            <section class="job">
              <p>Задача #{{ job.id }} · {{ job.filename }} · статус: <strong>{{ job.status }}</strong></p>
              <p>Обработано: {{ job.processed }} · импортировано: {{ job.imported }} · ошибок: {{ job.failed }}</p>
              @if (job.status === 'queued' || job.status === 'running') {
                <mat-progress-bar mode="indeterminate"></mat-progress-bar>
              }
              @if (job.errors.length) {
                <table mat-table [dataSource]="job.errors" class="job-errors">
                  <ng-container matColumnDef="row">
                    <th mat-header-cell *matHeaderCellDef>Строка</th>
                    <td mat-cell *matCellDef="let e">{{ e.row }}</td>
                  </ng-container>
                  <ng-container matColumnDef="message">
                    <th mat-header-cell *matHeaderCellDef>Ошибка</th>
                    <td mat-cell *matCellDef="let e">{{ e.message }}</td>
                  </ng-container>
                  <tr mat-header-row *matHeaderRowDef="cols"></tr>
                  <tr mat-row *matRowDef="let row; columns: cols"></tr>
                </table>
              }
            </section>
          }
        </mat-card-content>
      </mat-card>
    </div>
  `,
  styles: `
    form { display: flex; gap: 12px; align-items: center; margin: 16px 0; flex-wrap: wrap; }
    .error { color: #b3261e; }
    .job { margin-top: 16px; }
  `,
})
export class ImportPage {
  private readonly imports = inject(ImportService);
  private readonly jobId$ = new Subject<number>();

  readonly file = signal<File | null>(null);
  readonly busy = signal(false);
  readonly error = signal<string | null>(null);
  readonly cols = ['row', 'message'];
  readonly job$ = this.jobId$.pipe(
    switchMap((id) =>
      interval(1500).pipe(
        startWith(0),
        switchMap(() => this.imports.status(id)),
        takeWhile((job: ImportJob) => job.status === 'queued' || job.status === 'running', true),
      ),
    ),
  );

  onFile(event: Event): void {
    const input = event.target as HTMLInputElement;
    this.file.set(input.files?.[0] ?? null);
  }

  upload(): void {
    const file = this.file();
    if (!file) return;
    this.busy.set(true);
    this.error.set(null);
    this.imports.upload(file).subscribe({
      next: (job) => {
        this.busy.set(false);
        this.jobId$.next(job.id);
      },
      error: (err) => {
        this.busy.set(false);
        this.error.set(err?.error?.error || 'Не удалось поставить импорт в очередь');
      },
    });
  }
}
