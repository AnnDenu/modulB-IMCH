<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title', 'unit'])]
class Ingredient extends Model
{
    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class)->withPivot('amount')->withTimestamps();
    }
}
