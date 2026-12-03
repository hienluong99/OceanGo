<?php

namespace App\Domains\Crewing\Models;

use App\Domains\MasterData\Models\Country;
use App\Domains\MasterData\Models\Rank;
use App\Domains\Rotation\Models\SeafarerContract;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Seafarer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'seafarer_code',
        'first_name',
        'last_name',
        'date_of_birth',
        'nationality_iso2',
        'rank_id',
        'seaman_book_number',
        'passport_number',
        'home_airport',
        'phone',
        'email',
        'next_of_kin_name',
        'next_of_kin_phone',
        'next_of_kin_relation',
        'status',
        'notes',
    ];

    protected $appends = ['full_name'];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date:Y-m-d',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function nationality(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'nationality_iso2', 'iso2');
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function seaServices(): HasMany
    {
        return $this->hasMany(SeafarerSeaService::class)->orderByDesc('sign_on_date');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(SeafarerCertificate::class)->orderByDesc('is_current')->orderBy('expiry_date');
    }

    public function currentCertificates(): HasMany
    {
        return $this->hasMany(SeafarerCertificate::class)->where('is_current', true)->orderBy('expiry_date');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(SeafarerContract::class)->orderByDesc('contract_start_date');
    }
}
