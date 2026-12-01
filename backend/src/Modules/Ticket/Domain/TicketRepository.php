<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Domain;

use App\ApplicationBase\Response\Page;

interface TicketRepository
{
    public function save(Ticket $ticket): int;

    public function update(Ticket $ticket): void;

    public function findById(int $id): ?Ticket;

    public function fetchDetail(int $id): ?array;

    public function search(TicketSearchCriteria $criteria): Page;

    /** Gera o próximo número sequencial (formato HD-000001). */
    public function nextNumber(): string;
}