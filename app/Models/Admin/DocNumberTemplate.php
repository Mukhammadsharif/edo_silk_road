<?php

namespace App\Models\Admin;

use App\Models\Journal\JournalTypes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Шаблон автонумерации для типа документа (см. DocNumberService).
 */
class DocNumberTemplate extends Model
{
    protected $fillable = [
        'org_unit_id',
        'journal_type_id',
        'department_id',
        'prefix',
        'suffix',
        'padding',
        'start_number',
        'reset_yearly',
        'status',
        'created_by',
    ];

    protected $casts = [
        'reset_yearly' => 'boolean',
        'padding'      => 'integer',
        'start_number' => 'integer',
    ];

    public function journalType(): BelongsTo
    {
        return $this->belongsTo(JournalTypes::class, 'journal_type_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function counters(): HasMany
    {
        return $this->hasMany(DocNumberCounter::class, 'template_id');
    }
}
