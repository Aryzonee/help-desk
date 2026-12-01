import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormBuilder, FormControl, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { MaterialModule } from '../../../shared/material.module';
import { Attachment, TicketDetail, TicketDetailResponse } from '../../../shared/models/api.models';
import { UserService } from '../../users/user.service';
import { TicketService } from '../ticket.service';

@Component({
  selector: 'app-ticket-detail',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule, RouterLink, DatePipe],
  template: `
    <div class="container" style="max-width: 1000px">
      @if (ticket(); as t) {
        <div class="page-header">
          <h1>{{ t.number }} — {{ t.subject }}</h1>
          <div class="header-actions">
            @if (canEdit() && !t.closed_at) {
              <button mat-stroked-button [routerLink]="['/tickets', t.id, 'edit']">
                <mat-icon>edit</mat-icon> Editar
              </button>
            }
            @if (canClose()) {
              <button mat-raised-button color="warn" (click)="close()">
                <mat-icon>lock</mat-icon> Fechar
              </button>
            }
          </div>
        </div>

        <div class="grid">
          <!-- Informações -->
          <mat-card>
            <mat-card-title>Informações</mat-card-title>
            <mat-card-content>
              <mat-list>
                <mat-list-item>
                  <span matListItemTitle>Cliente</span>
                  <span matListItemLine>{{ t.customer_name }}</span>
                </mat-list-item>
                <mat-list-item>
                  <span matListItemTitle>Status</span>
                  <span matListItemLine>
                    <span class="status-chip status-{{ t.status }}">{{ t.status_label }}</span>
                  </span>
                </mat-list-item>
                <mat-list-item>
                  <span matListItemTitle>Prioridade</span>
                  <span matListItemLine class="priority-{{ t.priority }}">{{ t.priority_label }}</span>
                </mat-list-item>
                <mat-list-item>
                  <span matListItemTitle>Categoria</span>
                  <span matListItemLine>{{ t.category_name ?? '—' }}</span>
                </mat-list-item>
                <mat-list-item>
                  <span matListItemTitle>Responsável</span>
                  <span matListItemLine>{{ t.assigned_name ?? 'Não atribuído' }}</span>
                </mat-list-item>
                <mat-list-item>
                  <span matListItemTitle>Prazo</span>
                  <span matListItemLine>{{ t.due_at ? (t.due_at | date: 'dd/MM/yyyy') : 'Sem prazo' }}</span>
                </mat-list-item>
                <mat-list-item>
                  <span matListItemTitle>Aberto em</span>
                  <span matListItemLine>{{ t.created_at | date: 'dd/MM/yyyy HH:mm' }}</span>
                </mat-list-item>
                @if (t.closed_at) {
                  <mat-list-item>
                    <span matListItemTitle>Fechado em</span>
                    <span matListItemLine>{{ t.closed_at | date: 'dd/MM/yyyy HH:mm' }}</span>
                  </mat-list-item>
                }
              </mat-list>

              <h3>Descrição</h3>
              <p class="description">{{ t.description }}</p>
            </mat-card-content>
          </mat-card>

          <!-- Ações -->
          <mat-card>
            <mat-card-title>Ações</mat-card-title>
            <mat-card-content class="actions">
              @if (canAssign() && !t.closed_at) {
                <mat-form-field appearance="outline" class="full-width">
                  <mat-label>Atribuir a analista</mat-label>
                  <mat-select [formControl]="analystCtrl" (selectionChange)="assign()">
                    @for (a of analysts(); track a.id) {
                      <mat-option [value]="a.id">{{ a.name }}</mat-option>
                    }
                  </mat-select>
                </mat-form-field>
              }

              @if (t.status !== 'closed') {
                <mat-form-field appearance="outline" class="full-width" style="margin-top: 16px">
                  <mat-label>Comentário</mat-label>
                  <textarea matInput [formControl]="commentForm.controls.comment" rows="4" maxlength="1000"></textarea>
                </mat-form-field>
                <button mat-raised-button color="primary" (click)="sendComment()" [disabled]="commentForm.invalid">
                  <mat-icon>send</mat-icon> Comentar
                </button>
              } @else {
                <p>Chamado fechado: não aceita mais alterações, comentários nem anexos.</p>
              }

              <mat-divider style="margin: 16px 0"></mat-divider>

              <h3>Anexos</h3>
              @if (t.status !== 'closed') {
                <input #fileInput type="file" hidden (change)="onFileSelected($event)" />
                <button mat-stroked-button (click)="fileInput.click()">
                  <mat-icon>attach_file</mat-icon> Anexar arquivo
                </button>
              }

              <mat-list dense>
                @for (att of attachments(); track att.id) {
                  <mat-list-item>
                    <mat-icon matListItemIcon>insert_drive_file</mat-icon>
                    <a matListItemTitle href="#" (click)="$event.preventDefault(); download(att)">
                      {{ att.original_name }}
                    </a>
                    <span matListItemLine>{{ formatSize(att.size_bytes) }}</span>
                  </mat-list-item>
                } @empty {
                  <span>Nenhum anexo.</span>
                }
              </mat-list>
            </mat-card-content>
          </mat-card>
        </div>

        <!-- Histórico -->
        <mat-card style="margin-top: 16px">
          <mat-card-title>Histórico</mat-card-title>
          <mat-card-content>
            @for (h of history(); track $index) {
              <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-body">
                  <div class="timeline-header">
                    <strong>{{ h.action_label }}</strong>
                    <span>{{ h.created_at | date: 'dd/MM/yyyy HH:mm' }}</span>
                  </div>
                  <p>{{ h.description }}</p>
                  <small>{{ h.user_name ?? 'Sistema' }}</small>
                </div>
              </div>
            } @empty {
              <span>Nenhum registro no histórico.</span>
            }
          </mat-card-content>
        </mat-card>
      } @else {
        <mat-progress-bar mode="indeterminate"></mat-progress-bar>
      }
    </div>
  `,
  styles: `
    .grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 16px; }
    .description { white-space: pre-wrap; line-height: 1.6; }
    .actions { display: flex; flex-direction: column; gap: 8px; }
    .timeline-item { display: flex; gap: 12px; margin-bottom: 16px; }
    .timeline-dot {
      width: 10px; height: 10px; border-radius: 50%;
      background: #3f51b5; margin-top: 6px; flex-shrink: 0;
    }
    .timeline-body { flex: 1; background: #f5f6fa; border-radius: 8px; padding: 10px 14px; }
    .timeline-header { display: flex; justify-content: space-between; }
    .timeline-header span { color: #888; font-size: 12px; }
    .timeline-body p { margin: 6px 0; }
    .timeline-body small { color: #999; }
    .header-actions { display: flex; gap: 8px; }
    @media (max-width: 900px) { .grid { grid-template-columns: 1fr; } }
  `,
})
export class TicketDetailComponent implements OnInit {
  readonly ticketsSvc = inject(TicketService);
  private readonly usersSvc = inject(UserService);
  private readonly auth = inject(AuthService);
  private readonly fb = inject(FormBuilder);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  readonly ticket = signal<TicketDetail | null>(null);
  readonly history = signal<TicketDetailResponse['history']>([]);
  readonly attachments = signal<Attachment[]>([]);
  readonly analysts = signal<{ id: number; name: string }[]>([]);

  readonly analystCtrl = new FormControl<number | null>(null);

  readonly commentForm = this.fb.nonNullable.group({
    comment: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(1000)]],
  });

  ngOnInit(): void {
    const id = Number(this.route.snapshot.paramMap.get('id'));
    this.load(id);
  }

  private load(id: number): void {
    this.ticketsSvc.getById(id).subscribe({
      next: (res) => {
        this.ticket.set(res.ticket);
        this.history.set(res.history);
      },
      // sem acesso / inexistente: o interceptor já mostra a mensagem; volta para a lista
      error: () => this.router.navigate(['/tickets']),
    });
    this.ticketsSvc.listAttachments(id).subscribe((atts) => this.attachments.set(atts));

    if (this.canAssign()) {
      this.usersSvc.search('analyst', 1, 100).subscribe((res) => this.analysts.set(res.data));
    }
  }

  canAssign(): boolean {
    return this.auth.currentRole() !== 'customer';
  }

  canEdit(): boolean {
    return this.auth.currentRole() !== 'customer';
  }

  canClose(): boolean {
    return this.ticket() !== null && !this.ticket()!.closed_at;
  }

  assign(): void {
    const t = this.ticket();
    const analystId = this.analystCtrl.value;
    if (!t || !analystId) {
      return;
    }
    this.ticketsSvc.assign(t.id, analystId).subscribe(() => {
      this.load(t.id);
    });
  }

  sendComment(): void {
    const t = this.ticket();
    if (!t || this.commentForm.invalid) {
      return;
    }
    this.ticketsSvc.comment(t.id, this.commentForm.getRawValue().comment).subscribe(() => {
      this.commentForm.reset();
      this.load(t.id);
    });
  }

  close(): void {
    const t = this.ticket();
    if (!t) {
      return;
    }
    this.ticketsSvc.close(t.id).subscribe(() => this.load(t.id));
  }

  onFileSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    const t = this.ticket();
    const file = input.files?.[0];
    if (!t || !file) {
      return;
    }
    this.ticketsSvc.upload(t.id, file).subscribe(() => {
      input.value = '';
      this.ticketsSvc.listAttachments(t.id).subscribe((atts) => this.attachments.set(atts));
    });
  }

  download(att: Attachment): void {
    this.ticketsSvc.download(att.id).subscribe((blob) => {
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = att.original_name;
      a.click();
      URL.revokeObjectURL(url);
    });
  }

  formatSize(bytes: number): string {
    if (bytes < 1024) {
      return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
      return `${(bytes / 1024).toFixed(1)} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
  }
}