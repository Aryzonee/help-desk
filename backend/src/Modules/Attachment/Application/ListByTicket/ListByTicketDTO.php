<?php

declare(strict_types=1);

namespace App\Modules\Attachment\Application\ListByTicket;

use App\ApplicationBase\Abstracts\DTOAbstract;

class ListByTicketDTO extends DTOAbstract
{
    public int $ticketId;
}
