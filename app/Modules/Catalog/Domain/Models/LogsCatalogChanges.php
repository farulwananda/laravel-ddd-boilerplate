<?php

namespace App\Modules\Catalog\Domain\Models;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Staff changes to the catalog are kept in the activity log (who changed which fields, from what to what).
 */
trait LogsCatalogChanges
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('catalog')->logAll()->logExcept(['created_at', 'updated_at'])->logOnlyDirty()->dontLogEmptyChanges();
    }
}
