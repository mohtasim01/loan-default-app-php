import { Component, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from './auth.service';

@Component({
  selector: 'app-login',
  imports: [FormsModule],
  template: `
    <main class="box">
      <h1>{{ mode() === 'login' ? 'Log in' : 'Create account' }}</h1>
      <p class="muted">Sign in to run the research model and keep your prediction history.</p>
      @if (error()) { <p class="error" role="alert">{{ error() }}</p> }
      <form (ngSubmit)="submit()">
        @if (mode() === 'register') {
          <label>Name <input name="name" [(ngModel)]="name" required maxlength="80" autocomplete="name" /></label>
        }
        <label>E-mail <input name="email" type="email" [(ngModel)]="email" required autocomplete="email" /></label>
        <label>Password <input name="password" type="password" [(ngModel)]="password" required minlength="8"
          autocomplete="current-password" /></label>
        <button type="submit" [disabled]="busy()">{{ mode() === 'login' ? 'Log in' : 'Register' }}</button>
      </form>
      <button type="button" class="link" (click)="toggle()">
        {{ mode() === 'login' ? 'No account? Register' : 'Have an account? Log in' }}
      </button>
    </main>
  `,
  styles: [`
    .box { max-width: 380px; margin: 56px auto; background: #fff; padding: 28px; border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0,0,0,.08); }
    h1 { margin-top: 0; }
    label { display: block; margin: 12px 0; font-size: .9rem; }
    input { display: block; width: 100%; margin-top: 4px; padding: 9px; border: 1px solid #b8c4d2; border-radius: 6px; }
    form button { width: 100%; padding: 10px; background: #1d5fa8; color: #fff; border: 0; border-radius: 6px; cursor: pointer; }
    .link { background: none; border: 0; color: #1d5fa8; cursor: pointer; margin-top: 14px; }
    .error { background: #fde8e8; color: #9b1c1c; padding: 8px 12px; border-radius: 6px; }
    .muted { color: #5b6b7d; font-size: .9rem; }
  `],
})
export class Login {
  private auth = inject(AuthService);
  private router = inject(Router);
  readonly mode = signal<'login' | 'register'>('login');
  readonly busy = signal(false);
  readonly error = signal('');
  name = '';
  email = '';
  password = '';

  toggle() { this.mode.set(this.mode() === 'login' ? 'register' : 'login'); this.error.set(''); }

  submit() {
    this.error.set('');
    this.busy.set(true);
    const call = this.mode() === 'login'
      ? this.auth.login(this.email, this.password)
      : this.auth.register(this.name, this.email, this.password);
    call.subscribe({
      next: () => { this.busy.set(false); this.router.navigateByUrl('/'); },
      error: (err) => {
        this.busy.set(false);
        this.error.set(err.status === 0 ? 'Cannot reach the PHP API.'
          : (err.error?.detail?.join?.(', ') || err.error?.error || 'Request failed'));
      },
    });
  }
}
