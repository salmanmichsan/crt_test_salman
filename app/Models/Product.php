<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;

#[Fillable(['name', 'picture', 'description', 'price', 'stock'])]
class Product extends Model
{
    protected function casts(): array
    {
        return [
            'name' => 'string',
            'picture' => 'string',
            'description' => 'string',
            'price' => 'integer',
            'stock' => 'integer',
        ];
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where(
                fn (Builder $q) => $q->where('name', 'like', "%{$search}%")
            ));
    }
}
