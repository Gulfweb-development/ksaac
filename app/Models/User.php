<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\AccountApproved;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Throwable;

// !IMPORTANT : This is a base user model. It is not for direct use.
class User extends Authenticatable implements HasMedia
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, InteractsWithMedia, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'mobile',
        'academic_title',
        'affiliation',
        'country',
        'password',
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
            'approved_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        // Accounts made here (admin, imports) are trusted; only JAC self-registrations wait for approval.
        static::creating(fn (User $user) => $user->approved_at ??= now());
    }

    /** Approve a researcher who registered on the JAC site and email them in the language they registered in. */
    public function approve(): void
    {
        if ($this->approved_at) {
            return;
        }

        $this->forceFill(['approved_at' => now()])->save();

        try {
            $this->notify((new AccountApproved)->locale($this->locale ?: 'ar'));
        } catch (Throwable $e) {
            // The approval stands even if the mail server is down.
            report($e);
        }
    }

    public function getImageUrlAttribute(): string
    {
        $url = $this->getFirstMediaUrl('users');

        return $url ?: 'https://ui-avatars.com/api/?name='.urlencode($this->name);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    /** Whether this reader may open the given journal issue (yearly subscription, or a single-issue purchase of it). */
    public function canReadIssue(Issue $issue): bool
    {
        return $this->subscriptions()->active()
            ->where(fn ($q) => $q->whereNull('issue_id')->orWhere('issue_id', $issue->getKey()))
            ->exists();
    }
}
