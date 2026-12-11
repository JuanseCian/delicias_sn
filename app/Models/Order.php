<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable(['code', 'customer_name', 'phone', 'whatsapp_consent_at', 'whatsapp_consent_ip', 'delivery_type', 'address', 'delivery_date', 'time_slot', 'payment_method', 'subtotal', 'discount_code_id', 'discount_code', 'discount', 'deposit', 'status', 'notes', 'submission_token'])]
#[Hidden(['access_token'])]
class Order extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pendiente';

    public const STATUS_DELIVERED = 'entregado';

    public const STATUS_CANCELLED = 'cancelado';

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->access_token ??= Str::random(48);
        });
    }

    public function ensureAccessToken(): string
    {
        if (filled($this->access_token)) {
            return (string) $this->access_token;
        }

        $this->forceFill(['access_token' => Str::random(48)])->saveQuietly();

        return (string) $this->access_token;
    }

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'deposit' => 'integer',
            'review_invite_sent_at' => 'datetime',
            'whatsapp_consent_at' => 'datetime',
        ];
    }

    /**
     * Total a pagar: subtotal de productos menos el descuento aplicado.
     *
     * @return Attribute<int, never>
     */
    protected function total(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->subtotal - (int) $this->discount);
    }

    /** @return BelongsTo<DiscountCode, $this> */
    public function discountCode(): BelongsTo
    {
        return $this->belongsTo(DiscountCode::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function whatsappMessages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class);
    }

    public function canBeReviewed(): bool
    {
        return $this->status === self::STATUS_DELIVERED && ! $this->review()->exists();
    }
}
