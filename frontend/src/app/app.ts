import { Component, inject } from '@angular/core';
import { Router, RouterLink, RouterOutlet } from '@angular/router';
import { AuthService } from './auth.service';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet, RouterLink],
  template: `
    <nav class="topbar">
      <a routerLink="/" class="brand">Loan Risk Lab</a>
      @if (auth.loggedIn()) {
        <a routerLink="/">Predict</a>
        <a routerLink="/history">My records</a>
        <span class="spacer"></span>
        <span class="who">{{ auth.user()?.name }}</span>
        <button type="button" (click)="logout()">Log out</button>
      }
    </nav>
    <router-outlet />
  `,
  styleUrl: './app.css',
})
export class App {
  readonly auth = inject(AuthService);
  private router = inject(Router);

  logout() {
    this.auth.logout();
    this.router.navigateByUrl('/login');
  }
}
