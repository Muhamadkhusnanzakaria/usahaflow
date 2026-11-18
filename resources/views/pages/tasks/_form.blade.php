@php
    $task = $task ?? null;
    $method = $method ?? 'POST';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-input
        name="title"
        label="Judul tugas"
        icon="clipboard"
        :value="old('title', $task?->title)"
        :error="$errors->first('title')"
        required
        autofocus
        placeholder="Siapkan draft materi onboarding"
    />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="space-y-1.5">
            <label for="status" class="block text-xs font-semibold text-ink-soft">Status</label>

            <select
                id="status"
                name="status"
                class="block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:outline-none focus:ring-2 focus:ring-ring/40 {{ filled($errors->first('status')) ? 'border-danger focus:border-danger focus:ring-danger/30' : 'border-line hover:border-line-strong focus:border-brand' }}"
            >
                @foreach (\App\Enums\TaskStatus::cases() as $option)
                    <option value="{{ $option->value }}" @selected(old('status', $task?->status?->value ?? 'todo') === $option->value)>
                        {{ $option->label() }}
                    </option>
                @endforeach
            </select>

            @if (filled($errors->first('status')))
                <p id="status-error" class="text-xs font-medium text-danger">{{ $errors->first('status') }}</p>
            @endif
        </div>

        <div class="space-y-1.5">
            <label for="priority" class="block text-xs font-semibold text-ink-soft">Prioritas</label>

            <select
                id="priority"
                name="priority"
                class="block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:outline-none focus:ring-2 focus:ring-ring/40 {{ filled($errors->first('priority')) ? 'border-danger focus:border-danger focus:ring-danger/30' : 'border-line hover:border-line-strong focus:border-brand' }}"
            >
                @foreach (\App\Enums\TaskPriority::cases() as $option)
                    <option value="{{ $option->value }}" @selected(old('priority', $task?->priority?->value ?? 'medium') === $option->value)>
                        {{ $option->label() }}
                    </option>
                @endforeach
            </select>

            @if (filled($errors->first('priority')))
                <p id="priority-error" class="text-xs font-medium text-danger">{{ $errors->first('priority') }}</p>
            @endif
        </div>

        <div class="space-y-1.5">
            <label for="assignee_id" class="block text-xs font-semibold text-ink-soft">Penanggung jawab (opsional)</label>

            <select
                id="assignee_id"
                name="assignee_id"
                class="block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:outline-none focus:ring-2 focus:ring-ring/40 {{ filled($errors->first('assignee_id')) ? 'border-danger focus:border-danger focus:ring-danger/30' : 'border-line hover:border-line-strong focus:border-brand' }}"
            >
                <option value="">Belum ditugaskan</option>

                @foreach ($members as $member)
                    <option value="{{ $member->id }}" @selected((string) old('assignee_id', $task?->assignee_id) === (string) $member->id)>
                        {{ $member->name }}
                    </option>
                @endforeach
            </select>

            @if (filled($errors->first('assignee_id')))
                <p id="assignee_id-error" class="text-xs font-medium text-danger">{{ $errors->first('assignee_id') }}</p>
            @else
                <p id="assignee_id-hint" class="text-xs text-muted">Penanggung jawab harus anggota workspace ini.</p>
            @endif
        </div>

        <x-input
            name="due_date"
            type="date"
            label="Tenggat tugas"
            :value="old('due_date', $task?->due_date?->toDateString())"
            :error="$errors->first('due_date')"
            @if ($project->deadline)
                hint="Tidak boleh melewati tenggat proyek ({{ $project->deadline->translatedFormat('d M Y') }})."
            @else
                hint="Opsional — proyek ini belum memiliki tenggat."
            @endif
        />
    </div>

    <x-textarea
        name="description"
        label="Deskripsi"
        :error="$errors->first('description')"
        hint="Opsional — detail pekerjaan, konteks, atau catatan teknis."
        placeholder="Jelaskan detail tugas ini..."
    >{{ old('description', $task?->description) }}</x-textarea>

    <div class="flex flex-col-reverse gap-2 border-t border-line/80 pt-5 sm:flex-row sm:items-center sm:justify-between">
        <x-button
            :href="$task ? route('projects.show', $task->project) : route('projects.show', $project)"
            variant="secondary"
        >
            Batal
        </x-button>

        <x-button type="submit" icon="check">
            {{ $submitLabel }}
        </x-button>
    </div>
</form>
