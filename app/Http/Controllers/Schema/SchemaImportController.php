<?php

namespace App\Http\Controllers\Schema;

use App\Http\Controllers\Controller;
use App\Services\Import\SchemaImportService;
use Illuminate\Http\Request;
use function dd;

class SchemaImportController extends Controller
{

    public function import(Request $request)
    {
        $user = $request->user();
        $source = $request->input('source');

        $request->validate([
            'target' => 'required|in:draft,published',
            'source' => 'in:excel,ldap'
        ]);

        switch ($source) {
            case 'excel':
                $request->validate([
                    'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
                ]);

                $params = ['file' => $request->file('file')];
                break;
            case 'ldap':
                $request->validate([
                    'host' => 'required|string',
                    'username' => 'required|string',
                    'password' => 'required|string',
                ]);

                $params = [
                    'host' => $request->host,
                    'username' => $request->username,
                    'password' => $request->password,
                ];
                break;
        }



        if ($request->target === 'published') {
            $tariff = $user->tariff;
            if (!$tariff || !$tariff->editable) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ваш тариф не позволяет импортировать в опубликованную схему'
                ], 403);
            }
        }

        try {
            $service = new SchemaImportService($request->user(), $request->target, $source, $params);
            $schema = $service->import();

            return response()->json([
                'success' => true,
                'message' => 'Схема успешно импортирована',
                'schema_id' => $schema->id_hash
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
