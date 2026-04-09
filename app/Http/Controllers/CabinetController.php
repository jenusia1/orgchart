<?php

namespace App\Http\Controllers;

use App\Models\Post\Post;
use App\Models\Schema\Employee;
use App\Models\Schema\Schema;
use App\Models\Tariff\Tariff;
use Illuminate\Http\Request;
use function dd;

class CabinetController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $tariffs = Tariff::where('id', '<>', 1)->get();

        $schema = Schema::where('user_id', $user->id)->first();

        $manuals = Post::inCategory('manual')
            ->whereNotNull('published_at')
            ->orderBy('published_at', 'desc')
            ->get();

        $tariff = $user->subscription?->tariff;

        $data = [
            'user' => $user,
            'subscribe' => $user->subscription,
            'tariffs' => $tariffs,
            'tariff' => $tariff,
            'manuals' => $manuals,
            'limits' => (object)[
                'employees' => $schema?->employees()->count() ?? 0,
                'departments' => $schema?->departments()->count() ?? 0,
                'invites' => Employee::where('schema_id', $schema?->id)
                        ->whereExists(function ($query) {
                            $query->select('id')
                                ->from('users')
                                ->whereColumn('users.email', 'employees.email');
                        })
                        ->count() ?? 0,
            ],
        ];

        return view('cabinet', $data);
    }
}
