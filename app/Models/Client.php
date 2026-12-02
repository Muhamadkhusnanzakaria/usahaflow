<?php

namespace App\Models;

use App\Enums\ClientStatus;
use App\Enums\ClientType;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['client_type', 'name', 'company_name', 'email', 'phone', 'address', 'city', 'country', 'notes', 'created_by'])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The portal token must never leak through array or JSON output.
     *
     * @var list<string>
     */
    protected $hidden = ['portal_token'];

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
        'client_type' => ClientType::class,
        'status' => ClientStatus::class,
    ];

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Enabling the portal is idempotent: the first share creates the token and
     * later calls keep it so already-sent links stay valid.
     */
    public function ensurePortalToken(): string
    {
        if ($this->portal_token === null) {
            $this->forceFill(['portal_token' => Str::random(64)])->save();
        }

        return $this->portal_token;
    }

    /**
     * Replace the token so a leaked or outdated portal link stops working.
     */
    public function rotatePortalToken(): string
    {
        $this->forceFill(['portal_token' => Str::random(64)])->save();

        return $this->portal_token;
    }

    public function portalUrl(): ?string
    {
        return $this->portal_token === null
            ? null
            : route('portal.public.show', ['token' => $this->portal_token]);
    }
}
