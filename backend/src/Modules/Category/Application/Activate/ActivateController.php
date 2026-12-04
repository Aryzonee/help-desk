<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Activate;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\Category;
use Psr\Http\Message\ResponseInterface;

class ActivateController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(IdDTO $dto): ResponseInterface
    {
        $category = Category::getById($dto->id) ?? throw new NotFoundException('Categoria não encontrada.');

        if ($category->getParentId() !== null && !Category::getById($category->getParentId())?->isActive()) {
            throw new ConflictException('Reative primeiro a categoria pai.');
        }

        Category::activate($dto->id);

        $this->audit->log($this->getAuthUser()->id, 'category.activate', 'category', (string) $dto->id);

        return $this->replyRequest(status: 204);
    }
}
