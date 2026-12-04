<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Create;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\Category;
use Psr\Http\Message\ResponseInterface;

class CreateController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(CreateDTO $dto): ResponseInterface
    {
        if (Category::getByName($dto->name) !== null) {
            throw new ConflictException('Já existe uma categoria com este nome.');
        }

        if ($dto->parentId !== null && Category::getById($dto->parentId) === null) {
            throw new NotFoundException('Categoria pai não encontrada.');
        }

        $category = Category::create($dto->name, $dto->description, $dto->parentId);
        $id = $category->save();

        $this->audit->log($this->getAuthUser()->id, 'category.create', 'category', (string) $id);

        return $this->replyRequest((Category::getById($id) ?? $category)->toArray(), 201);
    }
}
