<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Support\Money;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'workspace_id',
    'client_id',
    'issue_date',
    'due_date',
    'client_name',
    'client_email',
    'client_phone',
    'client_address',
    'notes',
    'tax_rate',
    'created_by',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The public share token must never leak through array or JSON output.
     *
     * @var list<string>
     */
    protected $hidden = ['public_token'];

    /**
     * Every query is constrained to the active workspace. When no workspace
     * context exists, the scope fails closed instead of leaking all tenants.
     */
    protected static function booted(): void
    {
        static::addGlobalScope(new Scopes\WorkspaceScope);
    }

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'status' => InvoiceStatus::class,
        'issue_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'last_reminder_at' => 'datetime',
        'reminder_count' => 'integer',
    ];

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_at')->orderBy('id');
    }

    public function isDraft(): bool
    {
        return $this->status === InvoiceStatus::Draft;
    }

    /**
     * Draft invoices stay private; only issued documents can be shared.
     */
    public function isShareable(): bool
    {
        return ! $this->isDraft() && $this->public_token !== null;
    }

    /**
     * Make sure the invoice owns a share token. Tokens are created when an
     * invoice is issued, so this only fills legacy or manually created rows.
     */
    public function ensurePublicToken(): string
    {
        if ($this->public_token === null) {
            $this->forceFill(['public_token' => Str::random(64)])->save();
        }

        return $this->public_token;
    }

    public function publicUrl(): ?string
    {
        return $this->public_token === null
            ? null
            : route('invoices.public.show', ['token' => $this->public_token]);
    }

    public function publicPdfUrl(): ?string
    {
        return $this->public_token === null
            ? null
            : route('invoices.public.pdf', ['token' => $this->public_token]);
    }

    /**
     * Amount still owed: total minus recorded payments, computed with exact
     * decimal arithmetic.
     */
    public function balanceDue(): string
    {
        return Money::sub($this->total, $this->paid_amount);
    }

    /**
     * Recompute the recorded payment sum and let the status follow it
     * automatically. Draft invoices keep their status — payment statuses only
     * apply once the invoice has been issued.
     */
    public function recalculatePaymentState(): void
    {
        // Only the tenant scope is lifted: the soft-delete scope must stay in
        // force so removed payments never count toward the paid amount.
        $sum = (string) $this->payments()
            ->withoutGlobalScope(Scopes\WorkspaceScope::class)
            ->sum('amount');

        $this->paid_amount = Money::round($sum);

        if ($this->status !== InvoiceStatus::Draft) {
            $this->status = $this->derivePaymentStatus($this->paid_amount, $this->total);
        }

        $this->save();
    }

    /**
     * Map a paid amount to the automatic invoice status.
     */
    private function derivePaymentStatus(string $paid, string $total): InvoiceStatus
    {
        if (Money::compare($paid, $total) >= 0) {
            return InvoiceStatus::Paid;
        }

        if (Money::compare($paid, '0') > 0) {
            return InvoiceStatus::PartiallyPaid;
        }

        return InvoiceStatus::Issued;
    }
}
