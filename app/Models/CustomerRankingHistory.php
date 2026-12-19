<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerRankingHistory extends Model
{
    protected $fillable = [
        'customer_id',
        'client_id',
        'salesperson_id',
        'from_ranking',
        'to_ranking',
        'changed_by',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesperson()
    {
        return $this->belongsTo(User::class, 'salesperson_id');
    }

    /**
     * One row per real move. Silent when the level did not change, so callers can
     * call it without checking first.
     */
    public static function record(Customer $customer, ?string $from, string $to, ?int $changedBy = null): ?self
    {
        if ($from === $to) {
            return null;
        }

        return self::create([
            'customer_id'    => $customer->id,
            'client_id'      => $customer->client_id,
            'salesperson_id' => $customer->salesperson_id,
            'from_ranking'   => $from,
            'to_ranking'     => $to,
            'changed_by'     => $changedBy,
        ]);
    }

    /** Did this row move the client up the ladder? */
    public function isUpward(): bool
    {
        return Customer::rankingPosition($this->to_ranking) < Customer::rankingPosition($this->from_ranking);
    }

    public function isDownward(): bool
    {
        return Customer::rankingPosition($this->to_ranking) > Customer::rankingPosition($this->from_ranking);
    }
}
