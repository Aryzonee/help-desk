import { DatePipe } from '@angular/common';
import { Component, inject, OnInit, signal } from '@angular/core';
import { FormBuilder, FormControl, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { AuthService } from '../../services/auth/auth-service';
import { MaterialModule } from '../../shared/material.module';
import { Attachment, TicketDetail, TicketDetailResponse } from '../../shared/models/api.models';
import { UserService } from '../../services/api/user-service';
import { TicketService } from '../../services/api/ticket-service';

@Component({
  selector: 'app-ticket-detail',
  standalone: true,
  imports: [MaterialModule, ReactiveFormsModule, RouterLink, DatePipe],
  templateUrl: './ticket-detail.html',
  styleUrl: './ticket-detail.scss',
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