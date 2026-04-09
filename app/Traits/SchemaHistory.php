<?php

namespace App\Traits;

use App\Models\Schema\SchemaChange;
use Illuminate\Support\Facades\Auth;

trait SchemaHistory
{
    protected function history($schema_id, $entity, $field, $oldValue, $newValue, $batchId = null)
    {
        $oldDisplay = $this->formatValue($oldValue);
        $newDisplay = $this->formatValue($newValue);

        SchemaChange::create([
            'schema_id' => $schema_id,
            'entity_type' => $entity->getTable(),
            'entity_id' => $entity->id,
            'field' => $field,
            'old_value' => $oldDisplay,
            'new_value' => $newDisplay,
            'user_id' => Auth::id(),
            'batch_id' => $batchId
        ]);
    }

    protected function formatValue($value)
    {
        if (is_null($value)) return null;

        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return (string) $value;
    }
}
