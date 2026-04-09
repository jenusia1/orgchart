<?php

namespace App\Http\Controllers\Schema;

use App\Http\Controllers\Controller;
use App\Http\Helpers\HashIdHelper;
use App\Models\Schema\Schema;
use App\Traits\SchemaHistory;
use App\Traits\ValidatesSchemaAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use function in_array;
use function response;

class OrganizationController extends Controller
{
    use ValidatesSchemaAccess, SchemaHistory;

    public function updateField(Request $request, Schema $schema)
    {

        $organization = $this->getOrganizationFromHash($schema);

        $request->validate([
            'field' => 'required|in:name,color,logo,manager_id',
            'value' => 'required'
        ]);

        $value = $request->value;
        if (in_array($request->field, ['manager_id']) && $value) {
            if (!$decodedId = HashIdHelper::decode($value)) {
                return response()->json(['error' => 'Invalid reference id'], 422);
            }
            $value = $decodedId;
        }

        $oldValue = $organization->{$request->field};
        $newValue = $value;

        DB::transaction(function () use ($organization, $request, $oldValue, $newValue) {
            $this->history($organization->schema_id, $organization, $request->field, $oldValue, $newValue);
            $organization->update([$request->field => $newValue]);
        });

        return response()->json(['success' => true]);
    }

    public function uploadLogo(Request $request, Schema $schema)
    {
        $schemaHashId = HashIdHelper::encode($schema->id);

        $organization = $this->getOrganizationFromHash($schema);

        $request->validate(['logo' => 'required|image|max:5120']);

        if ($organization->logo) {
            Storage::disk('public')->delete(
                "schemas/{$schemaHashId}/organization/{$organization->logo}"
            );
        }

        $extension = $request->file('logo')->getClientOriginalExtension();
        $filename = uniqid() . '.' . $extension;

        $path = $request->file('logo')->storeAs(
            "schemas/{$schemaHashId}/organization",
            $filename,
            'public'
        );

        $this->history($organization->schema_id, $organization, 'logo', $organization->logo, $filename);

        $organization->update(['logo' => $filename]);

        return response()->json([
            'success' => true,
            'logo' => $organization->logo_url
        ]);
    }

}
