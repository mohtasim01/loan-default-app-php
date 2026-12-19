import { Routes } from '@angular/router';
import { authGuard } from './auth.guard';
import { Predictor } from './predictor';
import { Login } from './login';
import { History } from './history';

export const routes: Routes = [
  { path: '', component: Predictor, canActivate: [authGuard] },
  { path: 'history', component: History, canActivate: [authGuard] },
  { path: 'login', component: Login },
  { path: '**', redirectTo: '' },
];
