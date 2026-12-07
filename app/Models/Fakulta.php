<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Fakulta
 *
 * @property int $id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Collection|Prodi[] $prodis
 */
class Fakulta extends Model
{
    use HasFactory;

    protected $table = 'fakultas';

    protected $fillable = [
        'name',
    ];

    public function prodis()
    {
        return $this->hasMany(Prodi::class, 'fakultas_id');
    }
}
