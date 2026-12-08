<x-layouts.app :title="'Impor Proyek'">
    <div class="mx-auto w-full max-w-3xl space-y-6">
        <div>
            <a
                href="{{ route('projects.index') }}"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted transition hover:text-ink"
            >
                <x-icon name="chevron-right" class="size-3.5 rotate-180" />
                Kembali ke proyek
            </a>

            <h1 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                Impor proyek
            </h1>

            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                Unggah file CSV untuk menambahkan banyak proyek sekaligus. Seluruh baris divalidasi lebih dulu;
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
                action="{{ route('projects.import.store') }}"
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
                    <x-button type="submit" icon="archive">Impor proyek</x-button>

                    <x-button :href="route('projects.import.template')" variant="secondary" icon="receipt">
                        Unduh template
                    </x-button>

                    <x-button :href="route('projects.index')" variant="ghost">
                        Batal
                    </x-button>
                </div>
            </form>
        </x-card>

        <x-card title="Format kolom" description="Header boleh memakai nama Inggris atau Indonesia." padding="p-0">
            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Format kolom impor proyek</caption>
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
                            <td class="px-5 py-3 text-muted sm:px-6">Nama proyek, maksimal 120 karakter.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">client_email / email_klien</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Email klien di workspace aktif. Jika diisi, klien harus sudah ada.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">client / klien</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Nama klien sebagai alternatif email; harus unik di workspace.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">status</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">
                                <code class="rounded bg-surface-inset px-1 py-0.5 text-[0.6875rem]">planning</code>,
                                <code class="rounded bg-surface-inset px-1 py-0.5 text-[0.6875rem]">active</code>,
                                <code class="rounded bg-surface-inset px-1 py-0.5 text-[0.6875rem]">on_hold</code>,
                                <code class="rounded bg-surface-inset px-1 py-0.5 text-[0.6875rem]">completed</code>, atau
                                <code class="rounded bg-surface-inset px-1 py-0.5 text-[0.6875rem]">cancelled</code>;
                                label Indonesia juga diterima. Default planning.
                            </td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">start_date / tanggal_mulai</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Format <code class="rounded bg-surface-inset px-1 py-0.5 text-[0.6875rem]">YYYY-MM-DD</code> atau <code class="rounded bg-surface-inset px-1 py-0.5 text-[0.6875rem]">DD/MM/YYYY</code>.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">deadline / tenggat</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Tidak boleh mendahului tanggal mulai.</td>
                        </tr>
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink sm:px-6">description / deskripsi</td>
                            <td class="px-3 py-3 text-muted">Tidak</td>
                            <td class="px-5 py-3 text-muted sm:px-6">Deskripsi bebas, maksimal 5.000 karakter.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Batasan paket" description="Impor tetap mengikuti kapasitas paket aktif.">
            <p class="text-xs leading-relaxed text-muted">
                Jumlah proyek baru tidak boleh melebihi sisa kapasitas paket. Jika kapasitas tidak cukup,
                kurangi baris file atau ajukan upgrade ke Pro di halaman Langganan.
            </p>
        </x-card>
    </div>
</x-layouts.app>
