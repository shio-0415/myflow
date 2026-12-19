<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Status;
use App\Models\Tag;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $query = Task::with(['tags', 'status'])
            ->where('user_id', auth()->id());

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('tag_id')) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $request->tag_id));
        }

        if ($request->filled('status_id')) {
            $query->whereIn('status_id', (array) $request->status_id);
        }

        $sort = $request->get('sort', 'due_asc');
        match ($sort) {
            'due_desc' => $query->orderBy('due_date', 'desc'),
            'effort_desc' => $query->orderByRaw('estimated_minutes is null')->orderBy('estimated_minutes', 'desc')->orderBy('due_date', 'asc'),
            'effort_asc' => $query->orderByRaw('estimated_minutes is null')->orderBy('estimated_minutes', 'asc')->orderBy('due_date', 'asc'),
            default => $query->orderBy('due_date', 'asc'),
        };

        $tasks = $query->paginate(5)->withQueryString();
        $tags = Tag::visibleTo(auth()->id())->get();
        $statuses = Status::all();

        $favoriteIds = auth()->user()->favoriteTasks()->pluck('tasks.id')->all();

        $dailyMinutes = auth()->user()->daily_work_minutes;
        $counts = Task::where('user_id', auth()->id())->selectRaw('status_id, count(*) as total')->groupBy('status_id')->pluck('total', 'status_id');

        return view('tasks.index', compact('tasks', 'tags', 'statuses', 'favoriteIds', 'dailyMinutes', 'counts'));
    }

    public function create()
    {
        $tags = Tag::visibleTo(auth()->id())->get();
        $statuses = Status::all();

        return view('tasks.create', compact('tags', 'statuses'));
    }

    public function store(StoreTaskRequest $request)
    {
        $validated = $request->validated();

        $tagIds = $this->resolveTagIds($validated);
        unset($validated['tag_ids'], $validated['new_tag']);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('tasks', 'public');
        }
        unset($validated['image']);

        $validated['user_id'] = auth()->id();
        $validated['status_id'] = $validated['status_id'] ?? Status::NOT_STARTED;
        $validated['progress'] = $validated['progress'] ?? 0;

        $task = Task::create($validated);
        $task->tags()->sync($tagIds);

        return redirect()->route('tasks.index')->with('status', 'タスクを登録しました。');
    }

    public function show(Task $task)
    {
        $this->authorize('view', $task);

        $task->load(['tags', 'status', 'subtasks.status']);
        $statuses = Status::all();

        $isFavorited = auth()->user()->favoriteTasks()->where('task_id', $task->id)->exists();

        $dailyMinutes = auth()->user()->daily_work_minutes;

        return view('tasks.show', compact('task', 'isFavorited', 'dailyMinutes', 'statuses'));
    }

    public function edit(Task $task)
    {
        $this->authorize('update', $task);

        $tags = Tag::visibleTo(auth()->id())->get();
        $statuses = Status::all();

        return view('tasks.edit', compact('task', 'tags', 'statuses'));
    }

    public function update(UpdateTaskRequest $request, Task $task)
    {
        $this->authorize('update', $task);

        $validated = $request->validated();

        $tagIds = $this->resolveTagIds($validated);
        unset($validated['tag_ids'], $validated['new_tag']);

        if ($request->hasFile('image')) {
            if ($task->image_path) {
                Storage::disk('public')->delete($task->image_path);
            }
            $validated['image_path'] = $request->file('image')->store('tasks', 'public');
        }
        unset($validated['image']);

        if ($task->subtasks()->exists()) {
            unset($validated['progress']);
        } elseif ((int) $validated['status_id'] === Status::DONE) {
            $validated['progress'] = 100;
        } else {
            $validated['progress'] = $validated['progress'] ?? 0;
        }

        if ((int) $validated['status_id'] === Status::DONE && $task->completed_at === null) {
            $validated['completed_at'] = now();
        } elseif ((int) $validated['status_id'] !== Status::DONE) {
            $validated['completed_at'] = null;
        }

        $task->update($validated);
        $task->tags()->sync($tagIds);

        return redirect()->route('tasks.show', $task)->with('status', 'タスクを更新しました。');
    }

    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);

        if ($task->image_path) {
            Storage::disk('public')->delete($task->image_path);
        }

        $task->delete();

        return redirect()->route('tasks.index')->with('status', 'タスクを削除しました。');
    }

    private function resolveTagIds(array $validated): array
    {
        $tagIds = array_map('intval', $validated['tag_ids'] ?? []);

        $newTag = trim($validated['new_tag'] ?? '');

        if ($newTag !== '') {
            $tag = Tag::visibleTo(auth()->id())->where('name', $newTag)->first()
                ?? Tag::create(['name' => $newTag, 'user_id' => auth()->id()]);

            $tagIds[] = $tag->id;
        }

        return array_values(array_unique($tagIds));
    }
}
