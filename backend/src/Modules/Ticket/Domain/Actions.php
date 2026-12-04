<?php

declare(strict_types=1);

namespace App\Modules\Ticket\Domain;

use App\ApplicationBase\Response\Page;
use App\Modules\Ticket\Infra\TicketRepository;

trait Actions
{
    public static function getById(int $id): ?self
    {
        return TicketRepository::getById($id);
    }

    public static function getDetail(int $id): ?array
    {
        return TicketRepository::getDetail($id);
    }

    public static function search(
        ?string $q = null,
        ?string $status = null,
        ?string $priority = null,
        ?int $categoryId = null,
        ?int $customerId = null,
        ?int $assignedTo = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $page = 1,
        int $perPage = 15,
    ): Page {
        return TicketRepository::search($q, $status, $priority, $categoryId, $customerId, $assignedTo, $dateFrom, $dateTo, $page, $perPage);
    }

    public static function nextNumber(): string
    {
        return TicketRepository::nextNumber();
    }

    public static function addHistory(int $ticketId, ?int $userId, TicketHistoryAction $action, string $description): void
    {
        TicketRepository::addHistory($ticketId, $userId, $action, $description);
    }

    public static function getHistory(int $ticketId): array
    {
        return TicketRepository::getHistory($ticketId);
    }

    public function save(): int
    {
        return TicketRepository::save($this);
    }

    public function update(): void
    {
        TicketRepository::update($this);
    }
}
