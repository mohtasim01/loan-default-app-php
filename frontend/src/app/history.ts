import { Component, inject, signal } from '@angular/core';
import { DatePipe, PercentPipe } from '@angular/common';
import { PredictionService, RecordDetail, RecordSummary } from './prediction.service';

@Component({
  selector: 'app-history',
  imports: [DatePipe, PercentPipe],
  template: `
    <main class="wrap">
      <h1>My prediction records</h1>
      @if (error()) { <p class="error" role="alert">{{ error() }}</p> }
      @if (items().length === 0 && !error()) { <p class="muted">No records yet. Run a prediction first.</p> }
      @if (items().length) {
        <table>
          <thead><tr><th>#</th><th>When</th><th>Loan amount</th><th>Credit score</th><th>Default probability</th><th>Band</th><th></th></tr></thead>
          <tbody>
            @for (r of items(); track r.id) {
              <tr>
                <td>{{ r.id }}</td>
                <td>{{ r.created_at | date: 'medium' }}</td>
                <td>{{ r.loan_amount }}</td>
                <td>{{ r.Credit_Score }}</td>
                <td>{{ r.default_probability | percent: '1.1-1' }}</td>
                <td><span class="band band-{{ r.risk_band }}">{{ r.risk_band }}</span></td>
                <td><button type="button" (click)="open(r.id)">Details</button></td>
              </tr>
            }
          </tbody>
        </table>
      }
      @if (detail(); as d) {
        <section class="card">
          <h2>Record #{{ d.id }}: {{ d.result.label }}</h2>
          <p>Default probability <strong>{{ d.result.default_probability | percent: '1.1-1' }}</strong>
            (threshold {{ d.result.threshold | percent }}), model v{{ d.result.model_version }}</p>
          <h3>Top factors</h3>
          <ul>
            @for (e of d.result.explanation; track e.feature) {
              <li>{{ e.label }} = {{ e.value }} → {{ e.direction }} ({{ e.impact }})</li>
            }
          </ul>
          <h3>Submitted input</h3>
          <pre>{{ pretty(d.input) }}</pre>
        </section>
      }
    </main>
  `,
  styles: [`
    .wrap { max-width: 1000px; margin: 0 auto; padding: 28px 16px 64px; }
    table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; }
    th, td { padding: 9px 12px; text-align: left; border-bottom: 1px solid #e3e9f0; }
    th { background: #eaf0f7; }
    .band { padding: 2px 8px; border-radius: 10px; font-size: .8rem; background: #e3f6e8; }
    .band-Elevated { background: #fff1d6; } .band-High { background: #fde0e0; }
    .card { background: #fff; padding: 18px 22px; border-radius: 10px; margin-top: 20px; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
    pre { background: #f4f6f9; padding: 12px; overflow: auto; font-size: .8rem; }
    .error { background: #fde8e8; color: #9b1c1c; padding: 8px 12px; border-radius: 6px; }
    .muted { color: #5b6b7d; }
  `],
})
export class History {
  private api = inject(PredictionService);
  readonly items = signal<RecordSummary[]>([]);
  readonly detail = signal<RecordDetail | null>(null);
  readonly error = signal('');

  constructor() {
    this.api.records().subscribe({
      next: (r) => this.items.set(r.items),
      error: () => this.error.set('Could not load your records.'),
    });
  }

  open(id: number) {
    this.api.record(id).subscribe({
      next: (d) => this.detail.set(d),
      error: () => this.error.set('Could not load that record.'),
    });
  }

  pretty(v: unknown): string { return JSON.stringify(v, null, 2); }
}
