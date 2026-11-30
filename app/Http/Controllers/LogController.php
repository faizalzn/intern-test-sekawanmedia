<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;

class LogController extends Controller
{
    public function __invoke()
    {
        return view('logs', ['logs' => ActivityLog::with('user')->latest('id')->paginate(25)]);
    }
}
