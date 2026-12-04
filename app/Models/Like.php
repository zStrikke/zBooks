<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Un «Me ha servido» o un 👍 (#271): quién y a qué. Nadie más lo ve: solo cuenta.
 *
 * @property int $id
 * @property int $user_id
 * @property string $likeable_type
 * @property int $likeable_id
 */
class Like extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    /** @return MorphTo<Model, $this> */
    public function likeable(): MorphTo
    {
        return $this->morphTo();
    }
}
