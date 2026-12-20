<?php

namespace App\Http\Controllers;

use App\Models\Status;
use App\Models\Task;

class HomeController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $dailyMinutes = $user->daily_work_minutes;

        $tasks = Task::with(['tags', 'status'])
            ->where('user_id', $user->id)
            ->orderBy('due_date')
            ->get();

        $openTasks = $tasks->filter(fn ($t) => (int) $t->status_id !== Status::DONE)->values();
        $warnTasks = $openTasks->filter(fn ($t) => $t->isAtRisk($dailyMinutes))->values();
        $soonTasks = $openTasks->take(3);

        $counts = [
            Status::NOT_STARTED => $tasks->filter(fn ($t) => (int) $t->status_id === Status::NOT_STARTED)->count(),
            Status::IN_PROGRESS => $tasks->filter(fn ($t) => (int) $t->status_id === Status::IN_PROGRESS)->count(),
            Status::DONE => $tasks->filter(fn ($t) => (int) $t->status_id === Status::DONE)->count(),
        ];

        $week = collect(range(0, 6))->map(function ($i) use ($tasks) {
            $day = now()->startOfDay()->addDays($i);

            return [
                'date' => $day,
                'today' => $i === 0,
                'tasks' => $tasks->filter(fn ($t) => $t->due_date->isSameDay($day))->values(),
            ];
        });

        return view('home', compact('user', 'dailyMinutes', 'warnTasks', 'soonTasks', 'counts', 'week'));
    }
}
