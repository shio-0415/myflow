<x-app-layout>
    @php
        $dow = ['日', '月', '火', '水', '木', '金', '土'];
        $rel = function ($task) {
            $d = (int) now()->startOfDay()->diffInDays($task->due_date->copy()->startOfDay(), false);

            return $d < 0 ? '期限切れ' : ($d === 0 ? '今日' : 'あと' . $d . '日');
        };
        $pill = fn ($statusId) => match ((int) $statusId) {
            \App\Models\Status::DONE => 'bg-emerald-50 text-emerald-700',
            \App\Models\Status::IN_PROGRESS => 'bg-indigo-50 text-indigo-700',
            default => 'bg-slate-100 text-slate-700',
        };
    @endphp

    <div class="py-6 sm:py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div>
                <p class="text-sm text-slate-500">{{ now()->format('n月j日') }}（{{ $dow[now()->dayOfWeek] }}）</p>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">おかえりなさい、{{ $user->name }}さん</h1>
            </div>

            <div class="grid grid-cols-3 gap-2 sm:gap-3">
                @foreach ([[\App\Models\Status::NOT_STARTED, '未完了', 'bg-slate-400'], [\App\Models\Status::IN_PROGRESS, '進行中', 'bg-indigo-500'], [\App\Models\Status::DONE, '完了', 'bg-emerald-500']] as [$statusId, $label, $dot])
                    <div class="bg-white rounded-lg border border-slate-200 px-3 py-3 sm:px-5">
                        <div class="text-xs sm:text-sm text-slate-500 flex items-center gap-1.5"><span class="w-2 h-2 rounded-full {{ $dot }}"></span>{{ $label }}</div>
                        <div class="text-2xl font-bold mt-1">{{ $counts[$statusId] }}</div>
                    </div>
                @endforeach
            </div>

            <section>
                <h2 class="font-bold text-slate-900">今週の締め切り</h2>
                <div class="mt-3 flex sm:grid sm:grid-cols-7 gap-2 overflow-x-auto pb-1">
                    @foreach ($week as $d)
                        <div class="shrink-0 w-32 sm:w-auto rounded-xl p-2.5 min-h-[110px] {{ $d['today'] ? 'bg-slate-900 text-white' : 'bg-white ring-1 ring-slate-200' }}">
                            <div class="text-xs {{ $d['today'] ? 'text-slate-300' : 'text-slate-500' }}">
                                {{ $d['date']->format('n/j') }} {{ $dow[$d['date']->dayOfWeek] }}
                                @if ($d['today'])<span class="ml-1 font-semibold text-indigo-300">今日</span>@endif
                            </div>
                            <div class="mt-2 space-y-1.5">
                                @foreach ($d['tasks'] as $t)
                                    @php $risk = (int) $t->status_id !== \App\Models\Status::DONE && $t->isAtRisk($dailyMinutes); @endphp
                                    <a href="{{ route('tasks.show', $t) }}" class="block rounded-lg px-2 py-1.5 text-xs leading-snug {{ $risk ? 'bg-red-100 text-red-800 font-semibold' : ((int) $t->status_id === \App\Models\Status::DONE ? 'bg-slate-100 text-slate-400 line-through' : 'bg-indigo-50 text-indigo-900') }}">@if ($risk)⚠ @endif{{ $t->title }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section>
                <h2 class="font-bold text-red-700 flex items-center gap-2">⚠ 間に合わない可能性があるタスク <span class="text-xs font-semibold bg-red-100 text-red-700 rounded-full px-2 py-0.5">{{ $warnTasks->count() }}件</span></h2>
                <div class="mt-3 bg-white rounded-lg border border-red-200 divide-y divide-red-100">
                    @forelse ($warnTasks as $t)
                        <a href="{{ route('tasks.show', $t) }}" class="block px-4 sm:px-5 py-4 hover:bg-red-50/50">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-6">
                                <div class="flex-1 min-w-0">
                                    <div class="font-semibold break-words">{{ $t->title }}</div>
                                    <div class="text-sm text-slate-600 mt-0.5">期限 {{ $t->due_date->format('n/j H:i') }}・<span class="text-red-600 font-semibold">{{ $rel($t) }}</span></div>
                                </div>
                                <div class="flex gap-4 text-sm">
                                    <div><div class="text-xs text-slate-500">確保できる時間</div><div class="font-semibold">{{ \App\Models\Task::formatMinutes($t->availableMinutes($dailyMinutes)) }}</div></div>
                                    <div class="text-red-600 font-bold self-end">＜</div>
                                    <div><div class="text-xs text-slate-500">残りの工数</div><div class="font-semibold text-red-600">{{ \App\Models\Task::formatMinutes($t->remainingEffortMinutes()) }}</div></div>
                                </div>
                            </div>
                        </a>
                    @empty
                        <p class="px-4 sm:px-5 py-4 text-sm text-slate-600">間に合わない可能性のあるタスクは、ありません。</p>
                    @endforelse
                </div>
            </section>

            <section>
                <div class="flex items-center justify-between">
                    <h2 class="font-bold">期限が近いタスク</h2>
                    <a href="{{ route('tasks.index') }}" class="text-sm text-indigo-600 font-semibold">すべてのタスクを見る →</a>
                </div>
                <div class="mt-3 bg-white rounded-lg border border-slate-200 divide-y divide-slate-100">
                    @forelse ($soonTasks as $t)
                        <a href="{{ route('tasks.show', $t) }}" class="flex items-center gap-3 px-4 sm:px-5 py-3 hover:bg-slate-50">
                            <div class="flex-1 min-w-0">
                                <div class="font-medium truncate">{{ $t->title }}</div>
                                <div class="text-sm text-slate-500">{{ $t->due_date->format('n/j H:i') }}・{{ $rel($t) }}</div>
                            </div>
                            <span class="text-xs rounded-full px-2 py-0.5 shrink-0 {{ $pill($t->status_id) }}">{{ $t->status->name }}</span>
                        </a>
                    @empty
                        <p class="px-4 sm:px-5 py-4 text-sm text-slate-600">未完了のタスクは、ありません。</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
