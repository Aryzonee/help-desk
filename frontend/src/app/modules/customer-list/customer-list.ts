import { Component, inject, signal } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { PageEvent } from '@angular/material/paginator';
import { MaterialModule } from '../../shared/material.module';
import { Customer } from '../../shared/models/api.models';
import { CustomerService } from '../../services/api/customer-service';
import { CustomerFormDialogComponent } from '../../modals/customer-form/customer-form';

@Component({
  selector: 'app-customer-list',
  standalone: true,
  imports: [MaterialModule],
  templateUrl: './customer-list.html',
})
export class CustomerListComponent {
  private readonly dialog = inject(MatDialog);
  private readonly customersSvc = inject(CustomerService);

  readonly columns = ['name', 'email', 'document', 'phone', 'status', 'actions'];
  readonly customers = signal<Customer[]>([]);
  readonly total = signal(0);
  readonly perPage = signal(20);
  readonly pageIndex = signal(0);
  private searchTerm = '';

  constructor() {
    this.load();
  }

  private load(page = this.pageIndex() + 1): void {
    this.customersSvc.search(this.searchTerm, page, this.perPage()).subscribe((res) => {
      this.customers.set(res.data);
      this.total.set(res.meta.total);
      this.pageIndex.set(res.meta.page - 1);
    });
  }

  onSearch(event: Event): void {
    this.searchTerm = (event.target as HTMLInputElement).value;
    this.load(1);
  }

  onPage(event: PageEvent): void {
    this.perPage.set(event.pageSize);
    this.load(event.pageIndex + 1);
  }

  openCreate(): void {
    this.dialog
      .open(CustomerFormDialogComponent, { width: '480px', data: null })
      .afterClosed()
      .subscribe((saved) => saved && this.load());
  }

  openEdit(customer: Customer): void {
    this.dialog
      .open(CustomerFormDialogComponent, { width: '480px', data: customer })
      .afterClosed()
      .subscribe((saved) => saved && this.load());
  }

  deactivate(customer: Customer): void {
    const login = customer.user_id ? ' O acesso ao portal também será desativado.' : '';
    if (!confirm(`Desativar o cliente ${customer.name}? Os chamados e o histórico são mantidos.${login}`)) {
      return;
    }
    this.customersSvc.deactivate(customer.id).subscribe(() => this.load());
  }

  activate(customer: Customer): void {
    const login = customer.user_id ? ' O acesso ao portal também será reativado, com a senha anterior.' : '';
    if (!confirm(`Reativar o cliente ${customer.name}?${login}`)) {
      return;
    }
    this.customersSvc.activate(customer.id).subscribe(() => this.load());
  }
}