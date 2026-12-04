import { Component, inject, signal } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { PageEvent } from '@angular/material/paginator';
import { MaterialModule } from '../../shared/material.module';
import { ROLE_LABELS, Role, User } from '../../shared/models/api.models';
import { UserService } from '../../services/api/user-service';
import { UserFormDialogComponent } from '../../modals/user-form/user-form';

@Component({
  selector: 'app-user-list',
  standalone: true,
  imports: [MaterialModule],
  templateUrl: './user-list.html',
  styleUrl: './user-list.scss',
})
export class UserListComponent {
  private readonly dialog = inject(MatDialog);
  private readonly usersSvc = inject(UserService);

  readonly ROLE_LABELS = ROLE_LABELS;
  readonly roles = Object.keys(ROLE_LABELS) as Role[];
  readonly roleFilter = signal('');

  readonly columns = ['name', 'email', 'role', 'status', 'actions'];
  readonly users = signal<User[]>([]);
  readonly total = signal(0);
  readonly perPage = signal(20);
  readonly pageIndex = signal(0);

  constructor() {
    this.load();
  }

  private load(page = this.pageIndex() + 1): void {
    this.usersSvc.search(this.roleFilter(), page, this.perPage()).subscribe((res) => {
      this.users.set(res.data);
      this.total.set(res.meta.total);
      this.pageIndex.set(res.meta.page - 1);
    });
  }

  setRole(role: string): void {
    this.roleFilter.set(role);
    this.load(1);
  }

  onPage(event: PageEvent): void {
    this.perPage.set(event.pageSize);
    this.load(event.pageIndex + 1);
  }

  openCreate(): void {
    this.dialog
      .open(UserFormDialogComponent, { width: '460px', data: null })
      .afterClosed()
      .subscribe((saved) => saved && this.load());
  }

  openEdit(user: User): void {
    this.dialog
      .open(UserFormDialogComponent, { width: '460px', data: user })
      .afterClosed()
      .subscribe((saved) => saved && this.load());
  }

  deactivate(user: User): void {
    if (!confirm(`Desativar ${user.name}? A pessoa perde o acesso imediatamente.`)) {
      return;
    }
    this.usersSvc.deactivate(user.id).subscribe(() => this.load());
  }

  activate(user: User): void {
    if (!confirm(`Reativar ${user.name}? A pessoa volta a entrar com a senha que tinha.`)) {
      return;
    }
    this.usersSvc.activate(user.id).subscribe(() => this.load());
  }
}