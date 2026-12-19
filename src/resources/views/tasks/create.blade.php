<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">タスクを登録する</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('tasks.store') }}" enctype="multipart/form-data" class="bg-white p-6 shadow-sm rounded-lg space-y-4">
                @csrf

                <div>
                    <label for="title" class="block font-medium">タイトル（必須）</label>
                    <input id="title" name="title" type="text" value="{{ old('title') }}" class="w-full border-gray-300 rounded">
                    @error('title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="due_date" class="block font-medium">期限（必須）</label>
                    <input id="due_date" name="due_date" type="datetime-local" value="{{ old('due_date') }}" class="w-full border-gray-300 rounded">
                    @error('due_date') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block font-medium">タグ（1つ以上）</label>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($tags as $tag)
                            <label class="inline-flex items-center gap-1 text-sm">
                                <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" class="rounded border-gray-300" @checked(in_array($tag->id, old('tag_ids', [])))>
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
                            <option value="{{ $status->id }}" @selected(old('status_id', \App\Models\Status::NOT_STARTED) == $status->id)>{{ $status->name }}</option>
                        @endforeach
                    </select>
                    @error('status_id') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="estimated_minutes" class="block font-medium">工数（分）</label>
                    <input id="estimated_minutes" name="estimated_minutes" type="number" step="30" min="30" value="{{ old('estimated_minutes') }}" class="w-full border-gray-300 rounded">
                    @error('estimated_minutes') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <p class="text-sm text-gray-500 mt-1">30分単位で入力できます。入力すると、期限に間に合うかの警告が出ます。</p>
                </div>

                <div>
                    <label for="image" class="block font-medium">画像（任意・2MBまで）</label>
                    <input id="image" name="image" type="file" accept="image/*">
                    @error('image') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded">タスクを作成する</button>
                    <a href="{{ route('tasks.index') }}" class="px-4 py-2 border rounded">一覧に戻る</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
