import { DatePipe } from '@angular/common';
import { Component, DestroyRef, inject, OnInit, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormBuilder, FormControl, ReactiveFormsModule } from '@angular/forms';
import { PageEvent } from '@angular/material/paginator';
import { debounceTime, distinctUntilChanged, filter, startWith, switchMap } from 'rxjs';
import { RouterLink } from '@angular/router';
import { AuthService } from '../../services/auth/auth-service';
import { MaterialModule } from '../../shared/material.module';
import { Customer, PRIORITY_LABELS, STATUS_LABELS, TicketListItem, TicketPriority, TicketStatus } from '../../shared/models/api.models';
import { CustomerService } from '../../services/api/customer-service';
import { TicketService } from '../../services/api/ticket-service';

@Component({
  selector: 'app-ticket-list',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule, RouterLink, DatePipe],
  templateUrl: './ticket-list.html',
  styleUrl: './ticket-list.scss',
})
export class TicketListComponent implements OnInit {
  private readonly fb = inject(FormBuilder);
  private readonly ticketsSvc = inject(TicketService);
  private readonly customersSvc = inject(CustomerService);
  private readonly destroyRef = inject(DestroyRef);
  readonly auth = inject(AuthService);

  readonly columns = ['number', 'subject', 'customer', 'status', 'priority', 'assigned', 'created'].filter(
    (c) => c !== 'customer' || this.auth.currentRole() !== 'customer',
  );

  readonly tickets = signal<TicketListItem[]>([]);
  readonly total = signal(0);
  readonly perPage = signal(20);
  readonly pageIndex = signal(0);
  readonly loading = signal(false);

  readonly STATUS_LABELS = STATUS_LABELS;
  readonly PRIORITY_LABELS = PRIORITY_LABELS;
  readonly statusOptions = Object.keys(STATUS_LABELS) as TicketStatus[];
  readonly priorityOptions = Object.keys(PRIORITY_LABELS) as TicketPriority[];

  readonly filters = this.fb.nonNullable.group({
    q: [''],
    status: [''] as ('' | TicketStatus)[],
    priority: [''] as ('' | TicketPriority)[],
    customer: new FormControl<string | Customer>('', { nonNullable: true }),
  });

  customerOptions: Customer[] = [];
  readonly customerName = (c: Customer | string | null): string => (typeof c === 'string' ? c : (c?.name ?? ''));

  ngOnInit(): void {
    this.load(1);
    if (this.canAdvanceFilter()) {
      this.filters.controls.customer.valueChanges
        .pipe(
          startWith(''),
          filter((value): value is string => typeof value === 'string'),
          debounceTime(250),
          distinctUntilChanged(),
          switchMap((term) => this.customersSvc.search(term, 1, 20)),
          takeUntilDestroyed(this.destroyRef),
        )
        .subscribe((res) => (this.customerOptions = res.data));
    }
  }

  canAdvanceFilter(): boolean {
    return this.auth.currentRole() !== 'customer';
  }

  applyFilters(): void {
    this.load(1);
  }

  resetFilters(): void {
    this.filters.reset();
    this.load(1);
  }

  onPage(event: PageEvent): void {
    this.perPage.set(event.pageSize);
    this.load(event.pageIndex + 1);
  }

  private load(page: number): void {
    const f = this.filters.getRawValue();
    this.loading.set(true);

    this.ticketsSvc
      .search({
        q: f.q || undefined,
        status: f.status || undefined,
        priority: f.priority || undefined,
        category_id: undefined,
        customer_id: typeof f.customer === 'object' ? f.customer.id : undefined,
        page,
        per_page: this.perPage(),
      })
      .subscribe({
        next: (result) => {
          this.tickets.set(result.data);
          this.total.set(result.meta.total);
          this.perPage.set(result.meta.per_page);
          this.pageIndex.set(result.meta.page - 1);
        },
        error: () => this.loading.set(false),
        complete: () => this.loading.set(false),
      });
  }
}