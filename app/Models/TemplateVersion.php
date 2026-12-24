<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TemplateVersion extends Model
{
    use HasFactory;

    protected $fillable = ['template_id', 'version_number', 'component_structure', 'changelog', 'is_current'];

    protected $casts = [
        'component_structure' => 'array',
        'is_current' => 'boolean',
    ];

    public function template()
    {
        return $this->belongsTo(Template::class);
    }

    public function generatedWebsites()
    {
        return $this->hasMany(GeneratedWebsite::class);
    }
}
