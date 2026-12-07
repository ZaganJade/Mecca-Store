<?php

namespace App\Modules\Return\Domain;

use Database\Factories\ReturnEvidenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $return_id
 * @property string $path
 * @property string $mime_type
 * @property int $bytes
 * @property int $uploaded_by
 */
#[Fillable(['path', 'mime_type', 'bytes', 'uploaded_by', 'created_at'])]
class ReturnEvidence extends Model
{
    /** @use HasFactory<ReturnEvidenceFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'return_evidence';

    protected static function newFactory(): ReturnEvidenceFactory
    {
        return ReturnEvidenceFactory::new();
    }
}
