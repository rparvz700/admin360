<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class GenericDocument extends Model
{   
    // Tell Laravel to include virtual attributes in arrays/JSON
    protected $appends = ['primary_text'];

    use HasFactory, SoftDeletes;
    protected $table = 'generic_documents';
    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'category_id',
        'issue_date',
        'expiry_date',
        'file_path',
    ];
    public function documentable()
    {
        return $this->morphTo();
    }
    public function category()
    {
        return $this->belongsTo(GenericDocumentCategory::class, 'category_id');
    }
    public function attributes()
    {
        return $this->hasMany(GenericDocumentAttribute::class, 'category_id', 'category_id');
    }
    public function attributeValues()
    {
        return $this->hasMany(GenericDocumentAttributeValue::class, 'document_id');
    }

    public function getPrimaryTextAttribute()
    {
        // Return empty string if no related model is loaded
        if (!$this->documentable) {
            return '';
        }

        // Load config
        $documentableTypes = config('app.documentableTypes');
        $owner = $this->documentable;
        $ownerClass = get_class($owner);
        // Find the matching config entry
        foreach ($documentableTypes as $type => $data) {
            if (isset($data['class']) && $data['class'] === $ownerClass) {
                $field = $data['display_field'] ?? 'name';
                return $owner->{$field} ?? '';
            }
        }

        // Fallback if no match found
        return '';
    }

    public function scopeExpiringWithinDays($query, int $days)
    {
        $today = \Carbon\Carbon::today();
        $endDate = $today->copy()->addDays(max(0, $days));

        return $query->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', $today->toDateString())
            ->whereDate('expiry_date', '<=', $endDate->toDateString());
    }

    public function toDetailArray(int $expiryAlertDays = 15): array
    {
        $today = \Carbon\Carbon::today();
        $expiryStatus = 'no_expiry';
        $daysRemaining = null;

        if (!empty($this->expiry_date)) {
            $expDate = \Carbon\Carbon::parse($this->expiry_date)->startOfDay();
            $daysRemaining = (int) $today->diffInDays($expDate, false);
            if ($daysRemaining < 0) {
                $expiryStatus = 'expired';
            } elseif ($daysRemaining <= max(0, $expiryAlertDays)) {
                $expiryStatus = 'expiring_soon';
            } else {
                $expiryStatus = 'valid';
            }
        }

        return [
            'id' => $this->id,
            'category_name' => $this->category->category_name ?? 'Uncategorized',
            'issue_date' => $this->issue_date ? \Carbon\Carbon::parse($this->issue_date)->format('d M, Y') : null,
            'expiry_date' => $this->expiry_date ? \Carbon\Carbon::parse($this->expiry_date)->format('d M, Y') : null,
            'expiry_status' => $expiryStatus,
            'days_remaining' => $daysRemaining,
            'file_url' => $this->file_path ? asset('storage/' . $this->file_path) : null,
            'attributes' => $this->attributeValues->map(function ($av) {
                return [
                    'name' => $av->attribute->attribute_name ?? 'Attribute',
                    'value' => $av->value,
                ];
            })->values()->all(),
        ];
    }
}
