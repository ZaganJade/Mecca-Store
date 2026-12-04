<?php

namespace App\Modules\Notification\Domain;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $event_id
 * @property string $template
 * @property string $object_type
 * @property string $object_id
 * @property string $status
 * @property string|null $message_id
 * @property string|null $error_code
 */
#[Fillable(['event_id', 'template', 'object_type', 'object_id', 'status', 'message_id', 'error_code'])]
class NotificationDelivery extends Model {}
