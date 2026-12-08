<x-layouts.app :title="'Impor Klien'">
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a
                href="{{ route('clients.index') }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink"
            >
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke klien
            </a>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                Impor klien
            </h1>

            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                Unggah file CSV untuk menambahkan banyak klien sekaligus. Seluruh baris divalidasi lebih dulu;
                jika ada satu baris bermasalah, tidak ada data yang disimpan.
            </p>
        </div>

        @if ($errors->has('file'))
            <x-alert variant="danger">
                <p class="font-semibold">Impor gagal. Perbaiki file lalu coba lagi.</p>

                <ul class="mt-1.5 list-disc space-y-1 pl-4">
                    @foreach ($errors->get('file') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <x-card title="Unggah file CSV" description="Gunakan template agar nama kolom sesuai.">
            <form
                method="POST"
                action="{{ route('clients.import.store') }}"
                enctype="multipart/form-data"
                class="space-y-4"
            >
                @csrf

                <x-input
                    type="file"
                    name="file"
                    label="File CSV"
                    accept=".csv,text/csv"
                    hint="Maksimal 2 MB dan 1.000 baris. Baris pertama harus berisi header."
                />

                <div class="flex flex-wrap gap-2">
                    <x-button type="submit" icon="archive">Impor klien</x-button>

                    <x-button :href="route('clients.import.template')" variant="secondary" icon="receipt">
                        Unduh template
                    </x-button>

                    <x-button :href="route('clients.index')" variant="ghost">
                        Batal
                    </x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Format kolom" description="Header boleh memakai nama Inggris atau Indonesia." padding="p-0">
            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Format kolom impor klien</caption>
                    <thead>
                        <tr class="border-b border-line/80 bg-surface-muted/60 text-[0.6875rem] uppercase tracking-wide text-muted">
                            <th scope="col" class="px-5 py-2.5 font-semibold sm:px-6">Kolom</th>
                            <th scope="col" class="px-3 py-2.5 font-semibold">Wajib</th>
                            <th scope="col" class="px-5 py-2.5 font-semibold sm:px-6">Keterangan</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-line/80">
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">name / nama</td>
                            <td class="px-3 py-3 text-muted">Ya</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Nama kontak atau nama usaha, maksimal 120 karakter.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">email</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Harus unik per workspace; duplikat di file atau database ditolak.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">phone / telepon</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Nomor telepon, maksimal 32 karakter.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">company_name / perusahaan</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Nama perusahaan, maksimal 120 karakter.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">client_type / tipe</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6"><code class="rounded bg-surface-inset px-1 py-0.5 text-[0.6875rem]">individual</code> atau <code class="rounded bg-surface-inset px-1 py-0.5 text-[0.6875rem]">company</code>; default individual.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">address / alamat</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Alamat, maksimal 255 karakter.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">city / kota</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Kota, maksimal 80 karakter.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">country / negara</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Negara, maksimal 80 karakter.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">notes / catatan</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Catatan bebas, maksimal 2.000 karakter.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Batasan paket" description="Impor tetap mengikuti kapasitas paket aktif.">
            <p class="text-xs leading-relaxed text-muted">
                Jumlah klien baru tidak boleh melebihi sisa kapasitas paket. Jika kapasitas tidak cukup,
                kurangi baris file atau ajukan upgrade ke Pro di halaman Langganan.
            </p>
        </x-card>
    </div>
</x-layouts.app>
