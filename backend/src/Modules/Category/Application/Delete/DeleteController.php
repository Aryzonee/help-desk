<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Delete;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\Category;
use Psr\Http\Message\ResponseInterface;

class DeleteController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(IdDTO $dto): ResponseInterface
    {
        Category::getById($dto->id) ?? throw new NotFoundException('Categoria não encontrada.');

        Category::deactivate($dto->id);

        $this->audit->log($this->getAuthUser()->id, 'category.deactivate', 'category', (string) $dto->id);

        return $this->replyRequest(status: 204);
    }
}
