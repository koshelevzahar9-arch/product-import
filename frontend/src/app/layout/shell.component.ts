import { Component, inject } from '@angular/core';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { MatToolbarModule } from '@angular/material/toolbar';
import { MatButtonModule } from '@angular/material/button';
import { AuthService } from '../services/auth.service';

@Component({
  selector: 'app-shell',
  imports: [RouterOutlet, RouterLink, RouterLinkActive, MatToolbarModule, MatButtonModule],
  template: `
    <mat-toolbar color="primary">
      <span>Каталог</span>
      <a mat-button routerLink="/products" routerLinkActive="active">Товары</a>
      <a mat-button routerLink="/import" routerLinkActive="active">Импорт</a>
      <span class="toolbar-spacer"></span>
      <button mat-button type="button" (click)="auth.logout()">Выйти</button>
    </mat-toolbar>
    <router-outlet />
  `,
})
export class ShellComponent {
  readonly auth = inject(AuthService);
}
