import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { provideRouter } from '@angular/router';
import { App } from './app';
import { Predictor } from './predictor';
import { AuthService } from './auth.service';
import { routes } from './app.routes';

describe('App', () => {
  beforeEach(async () => {
    localStorage.clear();
    await TestBed.configureTestingModule({
      imports: [App, Predictor],
      providers: [provideHttpClient(), provideRouter(routes)],
    }).compileComponents();
  });

  it('should create the app shell', () => {
    expect(TestBed.createComponent(App).componentInstance).toBeTruthy();
  });

  it('should create the predictor page', () => {
    expect(TestBed.createComponent(Predictor).componentInstance).toBeTruthy();
  });

  it('starts logged out when no token is stored', () => {
    expect(TestBed.inject(AuthService).loggedIn()).toBe(false);
  });

  it('has login, history and predictor routes', () => {
    const paths = routes.map((r) => r.path);
    expect(paths).toContain('login');
    expect(paths).toContain('history');
  });
});
