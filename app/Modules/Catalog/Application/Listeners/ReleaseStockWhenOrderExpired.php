<?php

namespace App\Modules\Catalog\Application\Listeners;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Order\Events\OrderExpired;
use App\Shared\Messaging\Message;
use App\Shared\Messaging\MessageHandler;
use LogicException;

final class ReleaseStockWhenOrderExpired implements MessageHandler
{
    public function __construct(private ProductCatalog $catalog) {}

    public static function consumer(): string
    {
        return 'catalog.release-stock';
    }

    public function handle(Message $message): void
    {
        $message instanceof OrderExpired || throw new LogicException('Subscribe this handler to '.OrderExpired::name().'.');
        $this->catalog->releaseStock($message->quantitiesByProductId);
    }
}
