import { DatePipe } from '@angular/common';
import { HttpClient } from '@angular/common/http';
import { Component, inject, OnInit, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { environment } from '../../../environments/environment';
import { MaterialModule } from '../../shared/material.module';
import { ApiResponse, Indicators, STATUS_LABELS, TicketStatus } from '../../shared/models/api.models';

/**
 * Dashboard com indicadores: cards, distribuições e chamados recentes.
 */
@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [MaterialModule, DatePipe, RouterLink],
  template: `
    <div class="container">
      <div class="page-header">
        <h1>Dashboard</h1>
      </div>

      @if (loading()) {
        <mat-progress-bar mode="indeterminate"></mat-progress-bar>
      }

      @if (data(); as d) {
        <!-- Cards -->
        <div class="cards">
          <mat-card class="stat-card">
            <mat-icon color="primary">inbox</mat-icon>
            <div>
              <div class="stat-value">{{ d.totals['open'] ?? 0 }}</div>
              <div class="stat-label">Chamados abertos</div>
            </div>
          </mat-card>
          <mat-card class="stat-card">
            <mat-icon color="accent">pending_actions</mat-icon>
            <div>
              <div class="stat-value">{{ d.totals['in_progress'] ?? 0 }}</div>
              <div class="stat-label">Em andamento</div>
            </div>
          </mat-card>
          <mat-card class="stat-card">
            <mat-icon color="warn">schedule</mat-icon>
            <div>
              <div class="stat-value">{{ d.totals['created_today'] ?? 0 }}</div>
              <div class="stat-label">Abertos hoje</div>
            </div>
          </mat-card>
          <mat-card class="stat-card">
            <mat-icon>check_circle</mat-icon>
            <div>
              <div class="stat-value">{{ d.totals['resolved_today'] ?? 0 }}</div>
              <div class="stat-label">Resolvidos hoje</div>
            </div>
          </mat-card>
        </div>

        <div class="grid-2">
          <!-- Por status -->
          <mat-card>
            <mat-card-title>Chamados por status</mat-card-title>
            <mat-card-content>
              @for (item of d.by_status; track item.status) {
                <div class="bar-row">
                  <span>{{ statusLabel(item.status) }}</span>
                  <mat-progress-bar
                    mode="determinate"
                    [value]="percent(item.total, total(d.by_status))"
                  ></mat-progress-bar>
                  <span class="bar-value">{{ item.total }}</span>
                </div>
              }
            </mat-card-content>
          </mat-card>

          <!-- Por analista -->
          <mat-card>
            <mat-card-title>Carga por analista</mat-card-title>
            <mat-card-content>
              @for (item of d.per_analyst; track item.id) {
                <div class="bar-row">
                  <span>{{ item.name }}</span>
                  <mat-progress-bar
                    mode="determinate"
                    color="accent"
                    [value]="percent(item.total, total(d.per_analyst))"
                  ></mat-progress-bar>
                  <span class="bar-value">{{ item.total }}</span>
                </div>
              }
            </mat-card-content>
          </mat-card>
        </div>

        <!-- Recentes -->
        <mat-card style="margin-top: 16px">
          <mat-card-title>Chamados recentes</mat-card-title>
          <mat-card-content>
            <div class="table-scroll">
            <table class="recent-table">
              <thead>
                <tr>
                  <th>Número</th><th>Assunto</th><th>Cliente</th><th>Status</th><th>Aberto em</th>
                </tr>
              </thead>
              <tbody>
                @for (t of d.recent; track t.id) {
                  <tr>
                    <td><a [routerLink]="['/tickets', t.id]"><strong>{{ t.number }}</strong></a></td>
                    <td><a [routerLink]="['/tickets', t.id]">{{ t.subject }}</a></td>
                    <td>{{ t.customer_name }}</td>
                    <td>
                      <span class="status-chip status-{{ t.status }}">{{ statusLabel(t.status) }}</span>
                    </td>
                    <td>{{ t.created_at | date: 'dd/MM/yyyy HH:mm' }}</td>
                  </tr>
                } @empty {
                  <tr><td colspan="5">Nenhum chamado recente.</td></tr>
                }
              </tbody>
            </table>
            </div>
          </mat-card-content>
        </mat-card>
      }
    </div>
  `,
  styles: `
    .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 16px; }
    .stat-card { display: flex; flex-direction: row; align-items: center; gap: 12px; padding: 16px; }
    .stat-card mat-icon { font-size: 36px; width: 36px; height: 36px; }
    .stat-value { font-size: 28px; font-weight: 600; }
    .stat-label { color: #666; font-size: 13px; }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .bar-row { display: flex; align-items: center; gap: 8px; margin: 10px 0; }
    .bar-row span:first-child { width: 130px; font-size: 13px; }
    .bar-row mat-progress-bar { flex: 1; }
    .bar-value { width: 40px; text-align: right; font-size: 13px; font-weight: 600; }
    .table-scroll { overflow-x: auto; }
    .recent-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .recent-table th, .recent-table td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #eee; }
    @media (max-width: 900px) { .grid-2 { grid-template-columns: 1fr; } }
  `,
})
export class DashboardComponent implements OnInit {
  private readonly http = inject(HttpClient);

  readonly loading = signal(true);
  readonly data = signal<Indicators | null>(null);

  statusLabel(status: string): string {
    return STATUS_LABELS[status as TicketStatus] ?? status;
  }

  ngOnInit(): void {
    this.http
      .get<ApiResponse<Indicators>>(`${environment.apiUrl}/dashboard/indicators`)
      .subscribe((res) => {
        this.data.set(res.data);
        this.loading.set(false);
      });
  }

  total(rows: { total: string }[]): number {
    return rows.reduce((sum, r) => sum + Number(r.total), 0);
  }

  percent(value: string, total: number): number {
    return total === 0 ? 0 : Math.round((Number(value) / total) * 100);
  }
}