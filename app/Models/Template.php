<?php

namespace App\Models;

use App\Casts\BinaryFileData;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $original_name
 * @property string $file_path
 * @property int $uploaded_by
 */
class Template extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const DELETED_AT = 'archived_at';

    public const CELP_ROLES = ['celp_head', 'coordinator', 'celp_secretary'];

    public const SOURCES = [
        'celp' => 'CELP',
        'csa' => 'CSA',
    ];

    protected $fillable = ['original_name', 'file_path', 'file_data', 'file_mime', 'uploaded_by', 'source', 'file_size', 'file_sha256', 'file_disk'];

    protected $hidden = ['file_data'];

    protected $casts = ['file_data' => BinaryFileData::class, 'last_replaced_at' => 'datetime', 'current_version' => 'integer'];

    public static function sourceForRole(string $role): ?string
    {
        return match ($role) {
            'csa_director' => 'csa',
            'celp_head', 'coordinator', 'celp_secretary' => 'celp',
            default => null,
        };
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? 'Source unavailable';
    }

    public function canBeManagedBy(User $user): bool
    {
        return $user->canManageTemplates() && (
            $user->role === 'celp_head'
            || (int) $this->uploaded_by === (int) $user->id
            || ($this->source === 'celp' && in_array($user->role, self::CELP_ROLES, true))
        );
    }

    public function scopeManageableBy(Builder $query, User $user): void
    {
        if (! $user->canManageTemplates()) {
            $query->whereRaw('1 = 0');
        } elseif ($user->role !== 'celp_head') {
            $query->where(function (Builder $query) use ($user): void {
                $query->where('uploaded_by', $user->id);
                if (in_array($user->role, self::CELP_ROLES, true)) {
                    $query->orWhere('source', 'celp');
                }
            });
        }
    }

    public function versions()
    {
        return $this->hasMany(TemplateVersion::class)->orderByDesc('version_number');
    }

    public function events()
    {
        return $this->hasMany(TemplateEvent::class)->orderByDesc('id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
