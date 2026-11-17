@php
    $customer = $customer ?? null;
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
            label="Nama pelanggan"
            icon="user"
            :value="old('name', $customer?->name)"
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
            :value="old('phone', $customer?->phone)"
            :error="$errors->first('phone')"
            autocomplete="tel"
            placeholder="08xxxxxxxxxx"
        />

        <x-input
            name="email"
            type="email"
            label="Email"
            icon="mail"
            :value="old('email', $customer?->email)"
            :error="$errors->first('email')"
            autocomplete="email"
            placeholder="pelanggan@email.com"
            class="sm:col-span-2"
        />
    </div>

    <x-textarea
        name="notes"
        label="Catatan"
        :error="$errors->first('notes')"
        hint="Opsional — preferensi pelanggan, alamat, atau informasi penting lain."
        placeholder="Tulis catatan singkat tentang pelanggan ini..."
    >{{ old('notes', $customer?->notes) }}</x-textarea>

    <div class="flex flex-col-reverse gap-2 border-t border-line/80 pt-5 sm:flex-row sm:items-center sm:justify-between">
        <x-button :href="route('customers.index')" variant="secondary">
            Batal
        </x-button>

        <x-button type="submit" icon="check">
            {{ $submitLabel }}
        </x-button>
    </div>
</form>
