<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureImportance extends Model
{
    protected $table = 'feature_importance';

    protected $fillable = [
        'prediction_id',
        'feature_name',
        'importance_score',
        'explanation_text',
    ];

    public function prediction(): BelongsTo
    {
        return $this->belongsTo(Prediction::class);
    }
}
