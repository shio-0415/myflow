<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">タスクを編集する</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('tasks.update', $task) }}" enctype="multipart/form-data" class="bg-white p-6 shadow-sm rounded-lg space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="title" class="block font-medium">タイトル（必須）</label>
                    <input id="title" name="title" type="text" value="{{ old('title', $task->title) }}" class="w-full border-gray-300 rounded">
                    @error('title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="due_date" class="block font-medium">期限（必須）</label>
                    <input id="due_date" name="due_date" type="datetime-local" value="{{ old('due_date', $task->due_date->format('Y-m-d\TH:i')) }}" class="w-full border-gray-300 rounded">
                    @error('due_date') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-medium">タグ（1つ以上）</label>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($tags as $tag)
                            <label class="inline-flex items-center gap-1 text-sm">
                                <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" class="rounded border-gray-300" @checked(in_array($tag->id, old('tag_ids', $task->tags->pluck('id')->all())))>
                                {{ $tag->name }}
                            </label>
                        @endforeach
                    </div>
                    @error('tag_ids') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('tag_ids.*') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                    <label for="new_tag" class="block text-sm text-gray-600 mt-2">新しいタグを追加する（選んだタグに加わります）</label>
                    <input id="new_tag" name="new_tag" type="text" maxlength="30" value="{{ old('new_tag') }}" class="w-full border-gray-300 rounded" placeholder="例：資格">
                    @error('new_tag') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="status_id" class="block font-medium">状態</label>
                    <select id="status_id" name="status_id" class="w-full border-gray-300 rounded">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}" @selected(old('status_id', $task->status_id) == $status->id)>{{ $status->name }}</option>
                        @endforeach
                    </select>
                    @error('status_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="estimated_minutes" class="block font-medium">工数（分）</label>
                    <input id="estimated_minutes" name="estimated_minutes" type="number" step="30" min="30" value="{{ old('estimated_minutes', $task->estimated_minutes) }}" class="w-full border-gray-300 rounded">
                    @error('estimated_minutes') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <p class="text-sm text-gray-500 mt-1">30分単位で入力できます。</p>
                </div>

                <div>
                    @if ($task->subtasks()->exists())
                        <p class="block font-medium">進捗</p>
                        <p class="mt-1">{{ $task->progress }}%（サブタスクから自動計算）</p>
                    @else
                        <label for="progress" class="block font-medium">進捗（0〜100%）</label>
                        <input id="progress" name="progress" type="number" value="{{ old('progress', $task->progress) }}" class="w-full border-gray-300 rounded">
                        @error('progress') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    @endif
                </div>

                <div>
                    <label for="image" class="block font-medium">画像を差し替える（任意・2MBまで）</label>
                    @if ($task->image_path)
                        <img src="{{ asset('storage/' . $task->image_path) }}" alt="現在の画像" class="max-w-xs rounded mb-2">
                    @endif
                    <input id="image" name="image" type="file" accept="image/*">
                    @error('image') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded">更新する</button>
                    <a href="{{ route('tasks.show', $task) }}" class="px-4 py-2 border rounded">キャンセル</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
