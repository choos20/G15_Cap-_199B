<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $position
 * @property string|null $email
 * @property string|null $avatar_path
 * @property mixed|null $avatar_data
 * @property string|null $avatar_mime
 * @property int $sort_order
 */
class OrgOfficer extends Model
{
    protected $fillable = ['user_id', 'name', 'position', 'email', 'sort_order', 'avatar_path', 'avatar_data', 'avatar_mime'];

    /** The organization this officer belongs to. */
    public function organization()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Up to two initials for the avatar circle. */
    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))
            ->filter()
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->take(2)
            ->implode('');
    }

    public function avatarUrl(): ?string
    {
        if ($this->avatar_data) {
            return route('org.about.officers.avatar.show', ['officer' => $this->getKey()]);
        }

        return $this->avatar_path
            // Use the active request host instead of a potentially stale
            // APP_URL when the app is running behind DigitalOcean's proxy.
            ? url('/storage/' . ltrim($this->avatar_path, '/'))
            : null;
    }
}
