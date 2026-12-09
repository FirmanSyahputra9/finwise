<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\DatabaseNotification as BaseDatabaseNotification;

/**
 * @property string $display_time
 * @property string $display_datetime
 */
class DatabaseNotification extends BaseDatabaseNotification
{
    use SoftDeletes;
}
