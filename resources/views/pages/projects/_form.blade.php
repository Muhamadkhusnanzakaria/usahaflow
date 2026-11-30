@php
    $project = $project ?? null;
    $method = $method ?? 'POST';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-input
            name="name"
            label="Nama proyek"
            icon="folder"
            :value="old('name', $project?->name)"
            :error="$errors->first('name')"
            required
            autofocus
            placeholder="Redesign website katalog"
            class="sm:col-span-2"
        />

        <div class="space-y-1.5">
            <label for="client_id" class="block text-xs font-semibold text-ink-soft">Klien (opsional)</label>

            <select
                id="client_id"
                name="client_id"
                class="block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:outline-none focus:ring-2 focus:ring-ring/40 {{ filled($errors->first('client_id')) ? 'border-danger focus:border-danger focus:ring-danger/30' : 'border-line hover:border-line-strong focus:border-brand' }}"
            >
                <option value="">Tanpa klien</option>

                @if ($project?->client && $project->client->trashed())
                    <option value="{{ $project->client_id }}" selected>
                        {{ $project->client->name }} (klien dihapus)
                    </option>
                @endif

                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected((string) old('client_id', $project?->client_id) === (string) $client->id)>
                        {{ $client->name }}
                    </option>
                @endforeach
            </select>

            @if (filled($errors->first('client_id')))
                <p id="client_id-error" class="text-xs font-medium text-danger">{{ $errors->first('client_id') }}</p>
            @else
                <p id="client_id-hint" class="text-xs text-muted">Klien harus terdaftar di workspace ini.</p>
            @endif
        </div>

        <div class="space-y-1.5">
            <label for="status" class="block text-xs font-semibold text-ink-soft">Status</label>

            <select
                id="status"
                name="status"
                class="block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition focus:outline-none focus:ring-2 focus:ring-ring/40 {{ filled($errors->first('status')) ? 'border-danger focus:border-danger focus:ring-danger/30' : 'border-line hover:border-line-strong focus:border-brand' }}"
            >
                @foreach (\App\Enums\ProjectStatus::cases() as $option)
                    <option value="{{ $option->value }}" @selected(old('status', $project?->status?->value ?? 'planning') === $option->value)>
                        {{ $option->label() }}
                    </option>
                @endforeach
            </select>

            @if (filled($errors->first('status')))
                <p id="status-error" class="text-xs font-medium text-danger">{{ $errors->first('status') }}</p>
            @endif
        </div>

        <x-input
            name="start_date"
            type="date"
            label="Tanggal mulai"
            :value="old('start_date', $project?->start_date?->toDateString())"
            :error="$errors->first('start_date')"
        />

        <x-input
            name="deadline"
            type="date"
            label="Tenggat"
            :value="old('deadline', $project?->deadline?->toDateString())"
            :error="$errors->first('deadline')"
            hint="Tidak boleh mendahului tanggal mulai."
        />
    </div>

    <x-textarea
        name="description"
        label="Deskripsi"
        :error="$errors->first('description')"
        hint="Opsional — tujuan proyek, ruang lingkup, atau catatan penting."
        placeholder="Jelaskan ringkasan proyek ini..."
    >{{ old('description', $project?->description) }}</x-textarea>

    <div class="flex flex-col-reverse gap-2 border-t border-line/80 pt-5 sm:flex-row sm:items-center sm:justify-between">
        <x-button
            :href="$project ? route('projects.show', $project) : route('projects.index')"
            variant="secondary"
        >
            Batal
        </x-button>

        <x-button type="submit" icon="check">
            {{ $submitLabel }}
        </x-button>
    </div>
</form>
