<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    public const TYPE_CUSTOMER = 'customer_confirmation';
    public const TYPE_ADMIN = 'admin_notification';
    public const TYPE_TEST = 'test';

    protected $fillable = ['registration_id', 'recipient', 'email_type', 'subject', 'status', 'error_message', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->email_type) {
            self::TYPE_CUSTOMER => 'Customer voucher email',
            self::TYPE_ADMIN => 'Admin notification',
            default => 'Test email',
        };
    }
}
