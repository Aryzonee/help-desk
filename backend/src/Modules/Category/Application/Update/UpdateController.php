<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\Update;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\Audit\AuditLogger;
use App\ApplicationBase\Exceptions\ConflictException;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\Category;
use Psr\Http\Message\ResponseInterface;

class UpdateController extends ControllerAbstract
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function run(UpdateDTO $dto): ResponseInterface
    {
        $category = Category::getById($dto->id) ?? throw new NotFoundException('Categoria não encontrada.');

        if (strcasecmp($category->getName(), $dto->name) !== 0 && Category::getByName($dto->name) !== null) {
            throw new ConflictException('Já existe uma categoria com este nome.');
        }

        $category->rename($dto->name);
        $category->changeDescription($dto->description);
        $category->update();

        $this->audit->log($this->getAuthUser()->id, 'category.update', 'category', (string) $category->getId());

        return $this->replyRequest($category->toArray());
    }
}
