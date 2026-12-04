<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Application\Indicators;

use App\ApplicationBase\Abstracts\ControllerAbstract;
use App\Modules\Dashboard\Domain\Dashboard;
use Psr\Http\Message\ResponseInterface;

class IndicatorsController extends ControllerAbstract
{
    public function run(): ResponseInterface
    {
        return $this->replyRequest(Dashboard::getIndicators());
    }
}
