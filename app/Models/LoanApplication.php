<?php

namespace App\Models;

use App\Traits\HasEmploymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanApplication extends Model
{
    use HasEmploymentStatus;

    protected $fillable = [
        'applicant_name',
        'age',
        'income',
        'loan_amount',
        'credit_score',
        'employment_status',
        'status',
    ];

    protected $appends = ['employment_label'];

    protected $casts = [
        'employment_status' => 'integer',
    ];

    public function transformations(): HasMany
    {
        return $this->hasMany(Transformation::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }
}
