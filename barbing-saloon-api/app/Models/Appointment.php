<?php

namespace App\Models;

use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Shared\Enums\AppointmentSource;
use App\Domain\Shared\Enums\AppointmentStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property Carbon $appointment_date
 * @property AppointmentStatus $status
 * @property int|null $walk_in_sequence
 * @property string|null $payment_method
 * @property AppointmentPaymentStatus $payment_status
 * @property bool $deposit_paid
 * @property-read User|null $customer
 * @property-read Barber|null $barber
 * @property-read Service|null $service
 * @property-read Payment|null $payment
 * @property-read NoShowRecord|null $noShowRecord
 */
class Appointment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'booking_reference',
        'branch_id',
        'customer_id',
        'barber_id',
        'service_id',
        'appointment_type',
        'service_zone_id',
        'customer_address_id',
        'appointment_date',
        'appointment_time',
        'end_time',
        'total_duration_minutes',
        'total_amount',
        'travel_fee',
        'tip_amount',
        'discount_amount',
        'grand_total',
        'status',
        'cancellation_reason',
        'notes',
        'client_name',
        'client_phone',
        'client_email',
        'total_price',
        'deposit_paid',
        'deposit_amount',
        'source',
        'walk_in_sequence',
        'payment_method',
        'payment_status',
        'amount_due_minor',
        'payment_due_at',
        'draft_expires_at',
        'draft_step',
        'reminder_30m_sent_at',
        'no_show_marked_at',
        'no_show_marked_by',
        'no_show_auto',
        'no_show_warning_sent_at',
        'grace_extended_until',
        'grace_extension_count',
        'grace_extension_reason',
        'deposit_forfeited',
        'deposit_forfeited_at',
        'deposit_forfeited_by',
    ];

    protected $casts = [
        'status' => AppointmentStatus::class,
        'appointment_date' => 'date',
        'deposit_paid' => 'boolean',
        'total_amount' => 'integer',
        'travel_fee' => 'integer',
        'tip_amount' => 'integer',
        'discount_amount' => 'integer',
        'grand_total' => 'integer',
        'total_price' => 'integer',
        'deposit_amount' => 'integer',
        'source' => AppointmentSource::class,
        'walk_in_sequence' => 'integer',
        'payment_status' => AppointmentPaymentStatus::class,
        'amount_due_minor' => 'integer',
        'payment_due_at' => 'datetime',
        'draft_expires_at' => 'datetime',
        'reminder_30m_sent_at' => 'datetime',
        'no_show_marked_at' => 'datetime',
        'no_show_auto' => 'boolean',
        'no_show_warning_sent_at' => 'datetime',
        'grace_extended_until' => 'datetime',
        'grace_extension_count' => 'integer',
        'deposit_forfeited' => 'boolean',
        'deposit_forfeited_at' => 'datetime',
    ];

    public function setAppointmentDateAttribute(mixed $value): void
    {
        $this->attributes['appointment_date'] = $value ? Carbon::parse($value)->toDateString() : null;
    }

    public function isDraft(): bool
    {
        return $this->status === AppointmentStatus::draft || (is_string($this->status) && $this->status === 'draft');
    }

    public function isDraftExpired(): bool
    {
        return $this->draft_expires_at !== null && $this->draft_expires_at->isPast();
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<ServiceZone, $this>
     */
    public function serviceZone(): BelongsTo
    {
        return $this->belongsTo(ServiceZone::class);
    }

    /**
     * @return BelongsTo<Address, $this>
     */
    public function customerAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'customer_address_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return BelongsTo<Barber, $this>
     */
    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return HasMany<AppointmentItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(AppointmentItem::class);
    }

    /**
     * @return HasMany<AppointmentStatusHistory, $this>
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(AppointmentStatusHistory::class);
    }

    /**
     * @return HasOne<Payment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * @return HasOne<NoShowRecord, $this>
     */
    public function noShowRecord(): HasOne
    {
        return $this->hasOne(NoShowRecord::class);
    }

    /**
     * @return HasMany<RefundRequest, $this>
     */
    public function refundRequests(): HasMany
    {
        return $this->hasMany(RefundRequest::class);
    }

    /**
     * @return HasOne<RefundRequest, $this>
     */
    public function latestRefundRequest(): HasOne
    {
        return $this->hasOne(RefundRequest::class)->latestOfMany();
    }

    public function getVerificationCodeAttribute(): string
    {
        return $this->booking_reference ?: ('CC-'.str_pad($this->id, 5, '0', STR_PAD_LEFT));
    }
}
