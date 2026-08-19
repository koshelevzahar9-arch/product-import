import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Router } from '@angular/router';
import { tap } from 'rxjs';

@Injectable({ providedIn: 'root' })
export class AuthService {
  private readonly http = inject(HttpClient);
  private readonly router = inject(Router);
  private readonly key = 'token';

  token(): string | null {
    return localStorage.getItem(this.key);
  }

  login(email: string, password: string) {
    return this.http.post<{ token: string }>('/api/auth/login', { email, password }).pipe(
      tap((res) => localStorage.setItem(this.key, res.token)),
    );
  }

  logout(): void {
    localStorage.removeItem(this.key);
    void this.router.navigateByUrl('/login');
  }
}
