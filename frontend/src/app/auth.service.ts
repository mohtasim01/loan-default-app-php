import { Injectable, computed, inject, signal } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, tap } from 'rxjs';

export interface User { id: number; email: string; name: string; }
export interface AuthResponse { token: string; user: User; }

const TOKEN_KEY = 'loan_token';
const USER_KEY = 'loan_user';

/** Handles register / login / logout and keeps the bearer token in localStorage. */
@Injectable({ providedIn: 'root' })
export class AuthService {
  private http = inject(HttpClient);
  readonly apiBase = '/api';

  private readonly _user = signal<User | null>(this.readUser());
  readonly user = this._user.asReadonly();
  readonly loggedIn = computed(() => this._user() !== null && this.token() !== null);

  token(): string | null {
    try { return localStorage.getItem(TOKEN_KEY); } catch { return null; }
  }

  register(name: string, email: string, password: string): Observable<AuthResponse> {
    return this.http.post<AuthResponse>(`${this.apiBase}/auth/register`, { name, email, password })
      .pipe(tap((r) => this.store(r)));
  }

  login(email: string, password: string): Observable<AuthResponse> {
    return this.http.post<AuthResponse>(`${this.apiBase}/auth/login`, { email, password })
      .pipe(tap((r) => this.store(r)));
  }

  logout(): void {
    if (this.token()) {
      this.http.post(`${this.apiBase}/auth/logout`, {}).subscribe({ error: () => undefined });
    }
    try { localStorage.removeItem(TOKEN_KEY); localStorage.removeItem(USER_KEY); } catch { /* ignore */ }
    this._user.set(null);
  }

  private store(r: AuthResponse): void {
    try {
      localStorage.setItem(TOKEN_KEY, r.token);
      localStorage.setItem(USER_KEY, JSON.stringify(r.user));
    } catch { /* storage unavailable: session lasts until reload */ }
    this._user.set(r.user);
  }

  private readUser(): User | null {
    try {
      const raw = localStorage.getItem(USER_KEY);
      return raw ? (JSON.parse(raw) as User) : null;
    } catch { return null; }
  }
}
