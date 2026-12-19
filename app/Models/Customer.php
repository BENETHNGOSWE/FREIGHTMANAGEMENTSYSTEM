<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;
    protected $fillable = [
        'customer_no',
        'customer_firstname',
        'customer_middlename',
        'customer_lastname',
        'customer_address',
        'customer_photo',
        'customer_email',
        'customer_city',
        'customer_country',
        'phone',
        'customer_document',
        'customer_bio',
        'department_id',
        'user_id',
        'client_id',
        'salesperson_id',
        'ranking',
        'ranking_updated_at',
    ];

    /**
     * The four client ranking levels, highest first. A salesperson's job each month
     * is to move a client one step up this list.
     */
    public const RANKINGS = [
        'high'    => 'High',
        'medium'  => 'Medium',
        'low'     => 'Low',
        'dormant' => 'Dormant',
    ];

    public const RANKING_COLOURS = [
        'high'    => 'success',
        'medium'  => 'info',
        'low'     => 'warning',
        'dormant' => 'secondary',
    ];

    /** Position in RANKINGS, so a change can be described as up or down. */
    public static function rankingPosition(?string $ranking): int
    {
        $order = array_keys(self::RANKINGS);

        $position = array_search($ranking, $order, true);

        return $position === false ? count($order) - 1 : $position;
    }

    public static function rankingLabel(?string $ranking): string
    {
        return self::RANKINGS[$ranking] ?? 'Dormant';
    }

    public function scopeForSalesperson($query, $userId)
    {
        return $query->where('salesperson_id', $userId);
    }

    public function scopeRanked($query, string $ranking)
    {
        return $query->where('ranking', $ranking);
    }
   

  

    public function user()
    {
        return $this->belongsTo( User::class, 'user_id');
    }

    /** The salesperson this client belongs to. */
    public function salesperson()
    {
        return $this->belongsTo(User::class, 'salesperson_id');
    }

    public function loadpackages()
    {
        return $this->hasMany(Loadpackage::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function salesreports()
    {
        return $this->belongsTo(SalesReport::class);
    }
}
