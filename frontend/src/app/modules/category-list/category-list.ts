import { Component, inject, signal } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { MaterialModule } from '../../shared/material.module';
import { Category } from '../../shared/models/api.models';
import { CategoryService } from '../../services/api/category-service';
import { CategoryFormDialogComponent } from '../../modals/category-form/category-form';

@Component({
  selector: 'app-category-list',
  standalone: true,
  imports: [MaterialModule],
  templateUrl: './category-list.html',
  styleUrl: './category-list.scss',
})
export class CategoryListComponent {
  private readonly dialog = inject(MatDialog);
  private readonly categoriesSvc = inject(CategoryService);

  readonly columns = ['name', 'description', 'status', 'actions'];
  readonly categories = signal<Category[]>([]);

  constructor() {
    this.load();
  }

  private load(): void {
    this.categoriesSvc.search('', 1, 100).subscribe((res) => this.categories.set(this.asTree(res.data)));
  }

  private asTree(all: Category[]): Category[] {
    const roots = all.filter((c) => c.parent_id === null);
    const ordered = roots.flatMap((r) => [r, ...all.filter((c) => c.parent_id === r.id)]);
    return [...ordered, ...all.filter((c) => !ordered.includes(c))];
  }

  openCreate(): void {
    this.dialog
      .open(CategoryFormDialogComponent, { width: '440px', data: { category: null, categories: this.categories() } })
      .afterClosed()
      .subscribe((saved) => saved && this.load());
  }

  openEdit(category: Category): void {
    this.dialog
      .open(CategoryFormDialogComponent, { width: '440px', data: { category, categories: this.categories() } })
      .afterClosed()
      .subscribe((saved) => saved && this.load());
  }

  deactivate(category: Category): void {
    const children = this.categories().filter((c) => c.parent_id === category.id && c.is_active).length;
    const sub =
      children === 1 ? ' A subcategoria dela também será desativada.'
      : children > 1 ? ` As ${children} subcategorias dela também serão desativadas.`
      : '';
    if (!confirm(`Desativar a categoria ${category.name}? Ela deixa de aparecer em chamados novos; os chamados antigos não mudam.${sub}`)) {
      return;
    }
    this.categoriesSvc.deactivate(category.id).subscribe(() => this.load());
  }

  activate(category: Category): void {
    if (!confirm(`Reativar a categoria ${category.name}?`)) {
      return;
    }
    this.categoriesSvc.activate(category.id).subscribe(() => this.load());
  }
}