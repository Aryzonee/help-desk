<?php

declare(strict_types=1);

namespace App\Modules\Category\Application\GetById;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\ApplicationBase\DTO\IdDTO;
use App\ApplicationBase\Exceptions\NotFoundException;
use App\Modules\Category\Domain\Category;
use Psr\Http\Message\ResponseInterface;

class GetByIdController extends ControllerAbstract
{
    public function run(IdDTO $dto): ResponseInterface
    {
        $category = Category::getById($dto->id) ?? throw new NotFoundException('Categoria não encontrada.');

        return $this->replyRequest($category->toArray());
    }
}
