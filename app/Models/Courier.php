<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    protected $fillable = ['name', 'base_cost', 'cost_per_kg', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    // Ongkir dari berat total (gram): kg pertama = base_cost, kg berikutnya = cost_per_kg
    public function costFor(int $weightGram): int
    {
        $kg = max(1, (int) ceil($weightGram / 1000));

        return $this->base_cost + (($kg - 1) * $this->cost_per_kg);
    }
}