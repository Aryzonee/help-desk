import { Component, DestroyRef, inject, OnInit } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormBuilder, FormControl, ReactiveFormsModule, Validators } from '@angular/forms';
import { ErrorStateMatcher } from '@angular/material/core';
import { debounceTime, distinctUntilChanged, filter, startWith, switchMap, tap } from 'rxjs';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '../../services/auth/auth-service';
import { MaterialModule } from '../../shared/material.module';
import { Category, Customer, PRIORITY_LABELS, TicketPriority } from '../../shared/models/api.models';
import { CategoryService } from '../../services/api/category-service';
import { CustomerService } from '../../services/api/customer-service';
import { TicketService } from '../../services/api/ticket-service';

@Component({
  selector: 'app-ticket-form',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule, RouterLink],
  templateUrl: './ticket-form.html',
})
export class TicketFormComponent implements OnInit {
  private readonly fb = inject(FormBuilder);
  private readonly ticketsSvc = inject(TicketService);
  private readonly customersSvc = inject(CustomerService);
  private readonly categoriesSvc = inject(CategoryService);
  private readonly auth = inject(AuthService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly destroyRef = inject(DestroyRef);

  editing = false;
  id = 0;
  saving = false;

  categories: Category[] = [];

  readonly customerSearch = new FormControl<string | Customer>('', { nonNullable: true });
  customerOptions: Customer[] = [];
  readonly customerName = (c: Customer | string | null): string => (typeof c === 'string' ? c : (c?.name ?? ''));
  readonly customerError: ErrorStateMatcher = {
    isErrorState: () => this.form.controls.customer_id.invalid && this.form.controls.customer_id.touched,
  };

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
      this.watchCustomerSearch();
    }
  }

  private watchCustomerSearch(): void {
    this.customerSearch.valueChanges
      .pipe(
        startWith(''),
        tap((value) => typeof value === 'string' && this.form.controls.customer_id.setValue(null)),
        filter((value): value is string => typeof value === 'string'),
        debounceTime(250),
        distinctUntilChanged(),
        switchMap((term) => this.customersSvc.search(term, 1, 20)),
        takeUntilDestroyed(this.destroyRef),
      )
      .subscribe((res) => (this.customerOptions = res.data.filter((c) => c.is_active)));
  }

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
        due_at: res.ticket.due_at ? new Date(res.ticket.due_at.replace(' ', 'T')) : null,
      });
      this.form.controls.customer_id.disable();
      this.customerSearch.setValue(res.ticket.customer_name ?? '');
      this.customerSearch.disable();
    });
  }

  private loadCategories(): void {
    this.categoriesSvc.search('', 1, 100).subscribe((res) => {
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