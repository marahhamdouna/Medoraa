<?php

namespace App\Http\Controllers;

use App\Models\VisitAlert;
use Illuminate\Http\Request;
use Inertia\Inertia;

class VisitAlertController extends Controller
{
    private function alerts(Request $request)
    {
        return VisitAlert::where('user_id', $request->user()->id);
    }

    public function index(Request $request)
    {
        return Inertia::render('notifications/index', [
            'alerts' => $this->alerts($request)->latest('id')->simplePaginate(15),
        ]);
    }

    public function unread(Request $request)
    {
        return response()->json(['count' => $this->alerts($request)->whereNull('read_at')->count()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, ?int $id = null)
    {
        $query = $this->alerts($request);
        if ($id !== null) {
            $query->whereKey($id);
            $query->firstOrFail();
        }
        $query->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}
