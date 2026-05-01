<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModelVersion extends Model
{
    protected $fillable = [
        'version_name',
        'algorithm',
        'accuracy',
        'description',
        'status',
    ];

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }
}
