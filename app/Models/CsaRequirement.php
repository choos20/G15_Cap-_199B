<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
