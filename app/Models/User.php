<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasRoles, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'profile_image',
        'is_active',
        'primary_language_id',
        'secondary_language_id',
        'other_language_id',
        'team_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get all leads assigned to this user
     */
    public function assignedLeads()
    {
        return $this->hasMany(Lead::class, 'assigned_to');
    }

    /**
     * Get all products assigned to this user
     */
    public function products()
    {
        return $this->belongsToMany(Product::class, 'user_products')->withTimestamps();
    }

    /**
     * Get all follow-ups created by this user
     */
    public function followUps()
    {
        return $this->hasMany(FollowUp::class);
    }

    /**
     * Get all call logs created by this user
     */
    public function callLogs()
    {
        return $this->hasMany(CallLog::class);
    }

    /**
     * Get all audit logs for this user
     */
    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Get conversions made by this user
     */
    public function conversions()
    {
        return $this->hasMany(Conversion::class, 'converted_by');
    }

    /**
     * Get revenues submitted by this user
     */
    public function revenues()
    {
        return $this->hasMany(Revenue::class, 'submitted_by');
    }

    /**
     * Get the marketing/agency team this user belongs to
     */
    public function team()
    {
        return $this->belongsTo(Team::class, 'team_id');
    }

    /**
     * Get teams this user is a member of (Sales Teams)
     */
    public function salesTeams()
    {
        return $this->belongsToMany(SalesTeam::class, 'team_members', 'user_id', 'team_id')
            ->withPivot('role', 'joined_date', 'is_active')
            ->withTimestamps();
    }

    /**
     * Get teams where this user is the team lead
     */
    public function ledTeams()
    {
        return $this->hasMany(SalesTeam::class, 'team_lead_id');
    }

    /**
     * Get individual sales targets for this user
     */
    public function individualTargets()
    {
        return $this->hasMany(SalesTarget::class, 'user_id');
    }

    /**
     * Get current active target for this user
     */
    public function currentTarget()
    {
        return $this->individualTargets()
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->first();
    }

    /**
     * Get the primary language of this user
     */
    public function primaryLanguage()
    {
        return $this->belongsTo(Language::class, 'primary_language_id');
    }

    /**
     * Get the secondary language of this user
     */
    public function secondaryLanguage()
    {
        return $this->belongsTo(Language::class, 'secondary_language_id');
    }

    /**
     * Get the other language of this user
     */
    public function otherLanguage()
    {
        return $this->belongsTo(Language::class, 'other_language_id');
    }

    /**
     * Get the full URL for the profile image.
     */
    public function getProfileImageUrlAttribute(): ?string
    {
        if (!$this->profile_image) {
            return null;
        }

        // Check if it's already a full URL
        if (filter_var($this->profile_image, FILTER_VALIDATE_URL)) {
            return $this->profile_image;
        }

        return url('storage/' . $this->profile_image);
    }

    /**
     * Get device tokens for this user (used for FCM push).
     */
    public function deviceTokens()
    {
        return $this->hasMany(DeviceToken::class);
    }
}
