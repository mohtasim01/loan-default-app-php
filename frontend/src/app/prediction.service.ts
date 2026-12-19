import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';

export interface ExplanationItem {
  feature: string;
  label: string;
  value: string | number;
  impact: number;
  direction: 'increases risk' | 'decreases risk';
}

export interface PredictionResponse {
  id?: number;
  prediction: number;
  label: string;
  default_probability: number;
  threshold: number;
  risk_band: 'Low' | 'Elevated' | 'High';
  explanation: ExplanationItem[];
  ignored_inputs: string[];
  model_version: string;
  baseline: { default_probability: number; prediction: number; threshold: number; label: string; title: string };
  disclaimer?: string;
}

export interface ModelMetrics {
  accuracy: number; precision: number; recall: number; f1: number; auc: number;
  fn: number; fp: number; expected_cost: number;
}
export interface ModelInfo {
  title: string; version: string; threshold: number; training_rows: number; notes: string;
  test_metrics: ModelMetrics;
}

export interface RecordSummary {
  id: number; default_probability: number; label: string; risk_band: string; created_at: string;
  loan_amount: number | null; Credit_Score: number | null;
}
export interface RecordDetail {
  id: number; created_at: string; input: Record<string, string | number>; result: PredictionResponse;
}

@Injectable({ providedIn: 'root' })
export class PredictionService {
  private http = inject(HttpClient);

  // Always '/api': nginx (Docker / EC2) or proxy.conf.json (ng serve) forwards it to the PHP backend,
  // which in turn calls the internal Flask/XGBoost ML service.
  readonly apiBase = '/api';

  predict(payload: Record<string, string | number>): Observable<PredictionResponse> {
    return this.http.post<PredictionResponse>(`${this.apiBase}/predict`, payload);
  }

  modelInfo(): Observable<Record<string, ModelInfo>> {
    return this.http.get<Record<string, ModelInfo>>(`${this.apiBase}/model-info`);
  }

  records(): Observable<{ items: RecordSummary[] }> {
    return this.http.get<{ items: RecordSummary[] }>(`${this.apiBase}/predictions`);
  }

  record(id: number): Observable<RecordDetail> {
    return this.http.get<RecordDetail>(`${this.apiBase}/predictions/${id}`);
  }
}
