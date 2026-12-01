import { Component, inject, OnInit } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '../../../core/services/auth.service';
import { MaterialModule } from '../../../shared/material.module';
import { Category, PRIORITY_LABELS, TicketPriority } from '../../../shared/models/api.models';
import { CategoryService } from '../../categories/category.service';
import { CustomerService } from '../../customers/customer.service';
import { TicketService } from '../ticket.service';

@Component({
  selector: 'app-ticket-form',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule, RouterLink],
  template: `
    <div class="container">
      <div class="page-header">
        <h1>{{ editing ? 'Editar chamado #' + id : 'Novo chamado' }}</h1>
      </div>

      <mat-card>
        <mat-card-content>
          <form [formGroup]="form" (ngSubmit)="submit()">
            <mat-form-field appearance="outline" class="full-width">
              <mat-label>Assunto</mat-label>
              <input matInput formControlName="subject" maxlength="200" />
              @if (form.controls.subject.hasError('required') && form.controls.subject.touched) {
                <mat-error>Assunto é obrigatório.</mat-error>
              }
            </mat-form-field>

            <mat-form-field appearance="outline" class="full-width">
              <mat-label>Descrição</mat-label>
              <textarea matInput formControlName="description" rows="6" maxlength="5000"></textarea>
              @if (form.controls.description.hasError('required') && form.controls.description.touched) {
                <mat-error>Descrição é obrigatória.</mat-error>
              }
            </mat-form-field>

            <div class="form-grid">
              @if (canChooseCustomer()) {
                <mat-form-field appearance="outline">
                  <mat-label>Cliente</mat-label>
                  <mat-select formControlName="customer_id">
                    <mat-option [value]="null">Selecione...</mat-option>
                    @for (c of customers; track c.id) {
                      <mat-option [value]="c.id">{{ c.name }}</mat-option>
                    }
                  </mat-select>
                  @if (form.controls.customer_id.hasError('required') && form.controls.customer_id.touched) {
                    <mat-error>Cliente é obrigatório.</mat-error>
                  }
                </mat-form-field>
              }

              <mat-form-field appearance="outline">
                <mat-label>Categoria</mat-label>
                <mat-select formControlName="category_id">
                  <mat-option [value]="null">Sem categoria</mat-option>
                  @for (cat of availableCategories(); track cat.id) {
                    <mat-option [value]="cat.id">{{ categoryLabel(cat) }}</mat-option>
                  }
                </mat-select>
              </mat-form-field>

              <mat-form-field appearance="outline">
                <mat-label>Prioridade</mat-label>
                <mat-select formControlName="priority" required>
                  @for (p of priorities; track p) {
                    <mat-option [value]="p">{{ PRIORITY_LABELS[p] }}</mat-option>
                  }
                </mat-select>
              </mat-form-field>

              <mat-form-field appearance="outline">
                <mat-label>Prazo (opcional)</mat-label>
                <input matInput [matDatepicker]="dp" formControlName="due_at" />
                <mat-datepicker-toggle matSuffix [for]="dp"></mat-datepicker-toggle>
                <mat-datepicker #dp></mat-datepicker>
              </mat-form-field>
            </div>

            <div class="card-actions">
              <button mat-stroked-button type="button" routerLink="/tickets">Cancelar</button>
              <button mat-raised-button color="primary" type="submit" [disabled]="form.invalid || saving">
                {{ saving ? 'Salvando...' : 'Salvar chamado' }}
              </button>
            </div>
          </form>
        </mat-card-content>
      </mat-card>
    </div>
  `,
})
export class TicketFormComponent implements OnInit {
  private readonly fb = inject(FormBuilder);
  private readonly ticketsSvc = inject(TicketService);
  private readonly customersSvc = inject(CustomerService);
  private readonly categoriesSvc = inject(CategoryService);
  private readonly auth = inject(AuthService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);

  editing = false;
  id = 0;
  saving = false;

  customers: { id: number; name: string }[] = [];
  categories: Category[] = [];

  readonly PRIORITY_LABELS = PRIORITY_LABELS;
  readonly priorities = Object.keys(PRIORITY_LABELS) as TicketPriority[];

  readonly form = this.fb.nonNullable.group({
    subject: ['', [Validators.required, Validators.minLength(3), Validators.maxLength(200)]],
    description: ['', [Validators.required, Validators.minLength(4)]],
    customer_id: [null as number | null, this.canChooseCustomer() ? [Validators.required] : []],
    category_id: [null as number | null],
    priority: ['medium' as TicketPriority, [Validators.required]],
    due_at: [null as Date | null],
  });

  ngOnInit(): void {
    this.loadCategories();

    const idParam = this.route.snapshot.paramMap.get('id');
    if (idParam) {
      this.editing = true;
      this.id = Number(idParam);
      this.loadTicket(this.id);
    } else if (this.canChooseCustomer()) {
      this.loadCustomers();
    }
  }

  /** Só categorias ativas; a categoria atual do chamado aparece mesmo se tiver sido desativada. */
  availableCategories(): Category[] {
    const current = this.form.controls.category_id.value;
    return this.categories.filter((c) => c.is_active || c.id === current);
  }

  categoryLabel(cat: Category): string {
    const parent = cat.parent_id ? this.categories.find((c) => c.id === cat.parent_id) : undefined;
    return parent ? `${parent.name} › ${cat.name}` : cat.name;
  }

  canChooseCustomer(): boolean {
    return this.auth.currentRole() !== 'customer';
  }

  private loadTicket(id: number): void {
    this.ticketsSvc.getById(id).subscribe((res) => {
      this.form.patchValue({
        subject: res.ticket.subject,
        description: res.ticket.description,
        customer_id: res.ticket.customer_id,
        category_id: res.ticket.category_id,
        priority: res.ticket.priority,
        // "2026-12-15 00:00:00" vem em hora local; com "T" o Date interpreta como local
        due_at: res.ticket.due_at ? new Date(res.ticket.due_at.replace(' ', 'T')) : null,
      });
      this.form.controls.customer_id.disable();
      if (this.canChooseCustomer()) {
        this.loadCustomers();
      }
    });
  }

  private loadCustomers(): void {
    this.customersSvc.search('', 1, 100).subscribe((res) => {
      this.customers = res.data;
    });
  }

  private loadCategories(): void {
    this.categoriesSvc.search('', 1, 100).subscribe((res) => {
      // ordena por rótulo para subcategorias ficarem junto da categoria pai
      this.categories = res.data;
      this.categories.sort((a, b) => this.categoryLabel(a).localeCompare(this.categoryLabel(b), 'pt-BR'));
    });
  }

  submit(): void {
    if (this.form.invalid) {
      return;
    }

    this.saving = true;
    const raw = this.form.getRawValue();
    const payload = {
      subject: raw.subject,
      description: raw.description,
      customer_id: raw.customer_id,
      category_id: raw.category_id,
      priority: raw.priority,
      // envia só a data local (YYYY-MM-DD); toISOString converteria para UTC e deslocaria a hora
      due_at: raw.due_at
        ? `${raw.due_at.getFullYear()}-${String(raw.due_at.getMonth() + 1).padStart(2, '0')}-${String(raw.due_at.getDate()).padStart(2, '0')}`
        : null,
    };

    const request = this.editing ? this.ticketsSvc.update(this.id, payload) : this.ticketsSvc.create(payload);

    request.subscribe({
      next: (ticket) => this.router.navigate(['/tickets', ticket.id]),
      error: () => (this.saving = false),
    });
  }
}