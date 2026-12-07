<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $project_id
 * @property int $review_cycle
 * @property int|null $source_requirement_id
 * @property string $title
 * @property string|null $instructions
 * @property bool $is_required
 * @property bool $is_active
 * @property int|null $template_id
 * @property int|null $template_version_id
 * @property Carbon|null $due_date
 * @property int|null $created_by
 * @property string $location_scope
 * @property string $condition_key
 */
class CsaRequirement extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_required' => 'boolean', 'is_active' => 'boolean', 'due_date' => 'date'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function template()
    {
        return $this->belongsTo(Template::class)->withTrashed();
    }

    public function templateVersion()
    {
        return $this->belongsTo(TemplateVersion::class);
    }
}
