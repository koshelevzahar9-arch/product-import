import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { ImportJob } from '../models/product.model';

@Injectable({ providedIn: 'root' })
export class ImportService {
  private readonly http = inject(HttpClient);

  upload(file: File): Observable<ImportJob> {
    const body = new FormData();
    body.append('file', file);
    return this.http.post<ImportJob>('/api/import', body);
  }

  status(id: number): Observable<ImportJob> {
    return this.http.get<ImportJob>(`/api/import/${id}`);
  }

  latest(): Observable<{ job: ImportJob | null }> {
    return this.http.get<{ job: ImportJob | null }>('/api/import/latest');
  }
}
