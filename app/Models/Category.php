<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title'])]
class Category extends Model
{
    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }
}
