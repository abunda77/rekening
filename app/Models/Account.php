<?php

namespace App\Models;

use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory, HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'customer_id',
        'agent_id',
        'agent_supplier_id',
        'bank_name',
        'branch',
        'account_number',
        'opening_date',
        'expired_on',
        'note',
        'status',
        'is_vip',
        'mobile_banking',
        'cover_buku',
        'documents',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opening_date' => 'date',
            'expired_on' => 'date',
            'is_vip' => 'boolean',
            'documents' => 'array',
        ];
    }

    /**
     * Get the customer that owns this account.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the agent that referred this account.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    /**
     * Get the agent supplier that provided this account.
     *
     * @return BelongsTo<AgentSupplier, $this>
     */
    public function agentSupplier(): BelongsTo
    {
        return $this->belongsTo(AgentSupplier::class);
    }

    /**
     * Get cards associated with this account.
     *
     * @return HasMany<Card, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }

    /**
     * Get shipments associated with this account.
     *
     * @return HasMany<Shipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }
}
