@php
    $client = $client ?? null;
    $method = $method ?? 'POST';
    $control = 'block h-10 w-full rounded-xl border bg-surface px-3.5 text-sm text-ink shadow-[inset_0_1px_2px_rgba(15,23,42,0.04)] transition placeholder:text-muted/80 focus:outline-none focus:ring-2 focus:ring-ring/40';
    $state = filled($errors->first('client_type'))
        ? 'border-danger focus:border-danger focus:ring-danger/30'
        : 'border-line hover:border-line-strong focus:border-brand';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="space-y-1.5">
            <label for="client_type" class="block text-xs font-semibold text-ink-soft">Tipe klien</label>

            <select
                id="client_type"
                name="client_type"
                class="{{ $control }} {{ $state }}"
            >
                <option value="individual" @selected(old('client_type', $client?->client_type?->value ?? 'individual') === 'individual')>Individu</option>
                <option value="company" @selected(old('client_type', $client?->client_type?->value ?? 'individual') === 'company')>Perusahaan</option>
            </select>

            @if (filled($errors->first('client_type')))
                <p id="client_type-error" class="text-xs font-medium text-danger">{{ $errors->first('client_type') }}</p>
            @endif
        </div>

        <x-input
            name="company_name"
            label="Nama perusahaan"
            icon="building"
            :value="old('company_name', $client?->company_name)"
            :error="$errors->first('company_name')"
            hint="Wajib diisi klien perusahaan."
            placeholder="PT Senja Kopi Nusantara"
        />

        <x-input
            name="name"
            label="Nama klien"
            icon="user"
            :value="old('name', $client?->name)"
            :error="$errors->first('name')"
            required
            autofocus
            autocomplete="name"
            placeholder="Nama lengkap atau nama usaha"
        />

        <x-input
            name="phone"
            label="Telepon"
            icon="phone"
            :value="old('phone', $client?->phone)"
            :error="$errors->first('phone')"
            autocomplete="tel"
            placeholder="08xxxxxxxxxx"
        />

        <x-input
            name="email"
            type="email"
            label="Email"
            icon="mail"
            :value="old('email', $client?->email)"
            :error="$errors->first('email')"
            autocomplete="email"
            placeholder="klien@email.com"
            class="sm:col-span-2"
        />

        <x-input
            name="address"
            label="Alamat"
            icon="map-pin"
            :value="old('address', $client?->address)"
            :error="$errors->first('address')"
            autocomplete="street-address"
            placeholder="Jl. Melati No. 12"
        />

        <div class="grid grid-cols-2 gap-4">
            <x-input
                name="city"
                label="Kota"
                :value="old('city', $client?->city)"
                :error="$errors->first('city')"
                placeholder="Bandung"
            />

            <x-input
                name="country"
                label="Negara"
                :value="old('country', $client?->country)"
                :error="$errors->first('country')"
                placeholder="Indonesia"
            />
        </div>
    </div>

    <x-textarea
        name="notes"
        label="Catatan"
        :error="$errors->first('notes')"
        hint="Opsional — preferensi klien, konteks kerja sama, atau informasi penting lain."
        placeholder="Tulis catatan singkat tentang klien ini..."
    >{{ old('notes', $client?->notes) }}</x-textarea>

    <div class="flex flex-col-reverse gap-2 border-t border-line/80 pt-5 sm:flex-row sm:items-center sm:justify-between">
        <x-button
            :href="$client ? route('clients.show', $client) : route('clients.index')"
            variant="secondary"
        >
            Batal
        </x-button>

        <x-button type="submit" icon="check">
            {{ $submitLabel }}
        </x-button>
    </div>
</form>
