<flux:main>
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        {{-- Header Section --}}
        <div class="rounded-xl border border-neutral-200 bg-white p-6 dark:border-neutral-700 dark:bg-neutral-800">
            <flux:heading size="xl">Blocked IPs</flux:heading>
            <flux:text class="text-zinc-500 dark:text-zinc-400">
                Daftar alamat IP yang ditolak saat mengakses platform. Kandidat diambil dari response 4xx/5xx pada menu Activity.
            </flux:text>
        </div>

        {{-- Flash Message --}}
        @if(session('success'))
            <flux:callout variant="success">
                {{ session('success') }}
            </flux:callout>
        @endif

        {{-- Toolbar Section --}}
        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari IP, alasan, atau pemblokir..."
                        icon="magnifying-glass"
                        class="w-full sm:w-80"
                    />
                    <flux:select wire:model.live="filterState" class="w-44">
                        <option value="">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="expired">Kedaluwarsa</option>
                        <option value="inactive">Nonaktif</option>
                    </flux:select>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <flux:select wire:model.live="perPage" class="w-28">
                        <option value="15">15 / page</option>
                        <option value="30">30 / page</option>
                        <option value="50">50 / page</option>
                        <option value="100">100 / page</option>
                    </flux:select>
                    <flux:button wire:click="openModal" variant="primary" icon="plus">
                        Blokir IP
                    </flux:button>
                </div>
            </div>
        </div>

        {{-- Candidate Section --}}
        <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4 dark:border-amber-800/60 dark:bg-amber-950/20">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <flux:heading size="sm">Kandidat Blokir</flux:heading>
                    <flux:text class="text-xs text-zinc-600 dark:text-zinc-400">
                        IP dengan minimal {{ $minFailures }} response gagal (4xx/5xx) dalam {{ $windowHours }} jam terakhir.
                        Kandidat tidak diblokir otomatis.
                    </flux:text>
                </div>
                <flux:badge size="sm" color="amber">{{ $candidates->count() }} kandidat</flux:badge>
            </div>

            @if($candidates->isEmpty())
                <flux:text class="mt-3 text-sm text-zinc-500 dark:text-zinc-400">
                    Belum ada IP yang mencurigakan pada periode ini.
                </flux:text>
            @else
                <div class="mt-3 overflow-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs uppercase text-zinc-500 dark:text-zinc-400">
                            <tr>
                                <th class="px-3 py-2 font-semibold">IP Address</th>
                                <th class="px-3 py-2 font-semibold">Kegagalan</th>
                                <th class="px-3 py-2 font-semibold">Terakhir</th>
                                <th class="px-3 py-2 text-center font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-amber-200/70 dark:divide-amber-800/50">
                            @foreach($candidates as $candidate)
                                <tr wire:key="candidate-{{ $candidate->ip_address }}">
                                    <td class="px-3 py-2 font-mono text-xs text-zinc-900 dark:text-zinc-100">
                                        {{ $candidate->ip_address }}
                                    </td>
                                    <td class="px-3 py-2">
                                        <flux:badge size="sm" color="amber">{{ $candidate->failures }}x</flux:badge>
                                    </td>
                                    <td class="px-3 py-2 text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $candidate->last_seen->format('d M Y H:i') }}
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <flux:button wire:click="blockCandidate('{{ $candidate->ip_address }}')"
                                            size="sm" variant="filled" icon="no-symbol">
                                            Blokir
                                        </flux:button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Table Section --}}
        <div class="flex-1 overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-700 dark:bg-neutral-800">
            <div class="h-full overflow-auto">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 z-10 bg-gradient-to-r from-blue-600 to-cyan-600 text-white">
                        <tr>
                            <th class="px-4 py-3 font-semibold cursor-pointer whitespace-nowrap" wire:click="sortBy('ip_address')">
                                IP Address
                                @if($sortField === 'ip_address')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 font-semibold">Alasan</th>
                            <th class="px-4 py-3 font-semibold whitespace-nowrap">Diblokir Oleh</th>
                            <th class="px-4 py-3 font-semibold cursor-pointer whitespace-nowrap" wire:click="sortBy('blocked_until')">
                                Berakhir
                                @if($sortField === 'blocked_until')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-4 py-3 font-semibold cursor-pointer whitespace-nowrap" wire:click="sortBy('hits')">
                                Ditolak
                                @if($sortField === 'hits')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-4 py-3 font-semibold cursor-pointer whitespace-nowrap" wire:click="sortBy('last_hit_at')">
                                Terakhir Ditolak
                                @if($sortField === 'last_hit_at')
                                    <span class="ml-1">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                @endif
                            </th>
                            <th class="px-4 py-3 font-semibold text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @forelse($blockedIps as $blocked)
                            <tr wire:key="blocked-ip-{{ $blocked->id }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-700/50 transition-colors">
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs text-zinc-900 dark:text-zinc-100">
                                    {{ $blocked->ip_address }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <flux:badge size="sm" :color="$blocked->statusColor()">{{ $blocked->statusLabel() }}</flux:badge>
                                </td>
                                <td class="px-4 py-3 max-w-xs">
                                    <span class="text-zinc-600 dark:text-zinc-400 line-clamp-2">{{ $blocked->reason ?: '—' }}</span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-zinc-600 dark:text-zinc-400">
                                    {{ $blocked->blocked_by_name ?? $blocked->blocker?->name ?? 'System' }}
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $blocked->created_at->format('d M Y H:i') }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-zinc-500 dark:text-zinc-400">
                                    {{ $blocked->blocked_until?->format('d M Y H:i') ?? 'Permanen' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <flux:badge size="sm" :color="$blocked->hits > 0 ? 'red' : 'zinc'">{{ $blocked->hits }}x</flux:badge>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-zinc-500 dark:text-zinc-400">
                                    {{ $blocked->last_hit_at?->diffForHumans() ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <flux:button wire:click="view('{{ $blocked->id }}')" size="sm" variant="ghost" icon="eye" />
                                        <flux:button wire:click="openModal('{{ $blocked->id }}')" size="sm" variant="ghost" icon="pencil" />
                                        <flux:button wire:click="toggleActive('{{ $blocked->id }}')" size="sm" variant="ghost"
                                            :icon="$blocked->is_active ? 'pause' : 'play'" />
                                        <flux:button wire:click="confirmDelete('{{ $blocked->id }}')" size="sm" variant="ghost"
                                            icon="trash" class="text-red-500 hover:text-red-700" />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-zinc-500 dark:text-zinc-400">
                                    Belum ada alamat IP yang diblokir.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pagination Section --}}
        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            {{ $blockedIps->links() }}
        </div>

        {{-- Create/Edit Modal --}}
        <flux:modal wire:model="showModal" name="blocked-ip-modal" class="md:w-full max-w-xl">
            <div class="space-y-6">
                <flux:heading size="lg">{{ $editId ? 'Edit Blokir IP' : 'Blokir IP Baru' }}</flux:heading>

                <form wire:submit="save" class="space-y-4">
                    <flux:field>
                        <flux:label>Alamat IP</flux:label>
                        <flux:input wire:model="ipAddress" placeholder="contoh: 203.0.113.9" />
                        <flux:error name="ipAddress" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Alasan</flux:label>
                        <flux:textarea wire:model="reason" rows="3" placeholder="Alasan pemblokiran..." />
                        <flux:error name="reason" />
                    </flux:field>

                    <flux:checkbox wire:model.live="permanent" label="Blokir permanen" />

                    @if(! $permanent)
                        <flux:field>
                            <flux:label>Berakhir Pada</flux:label>
                            <flux:input type="datetime-local" wire:model="blockedUntil" />
                            <flux:error name="blockedUntil" />
                        </flux:field>
                    @endif

                    <div class="flex justify-end gap-3 pt-4">
                        <flux:button wire:click="closeModal" variant="ghost">Batal</flux:button>
                        <flux:button type="submit" variant="primary">
                            {{ $editId ? 'Simpan Perubahan' : 'Blokir IP' }}
                        </flux:button>
                    </div>
                </form>
            </div>
        </flux:modal>

        {{-- Delete Confirmation Modal --}}
        <flux:modal wire:model="showDeleteModal" name="blocked-ip-delete-modal" class="max-w-md">
            <div class="space-y-6">
                <flux:heading size="lg">Hapus Blokir IP</flux:heading>
                <flux:text>Entri blokir ini akan dihapus dan IP tersebut dapat mengakses platform kembali. Lanjutkan?</flux:text>
                <div class="flex justify-end gap-3">
                    <flux:button wire:click="cancelDelete" variant="ghost">Batal</flux:button>
                    <flux:button wire:click="delete" variant="danger">Hapus</flux:button>
                </div>
            </div>
        </flux:modal>

        {{-- View Modal --}}
        <flux:modal wire:model="showViewModal" name="blocked-ip-view-modal" class="md:w-full max-w-2xl">
            <div class="space-y-6">
                <div class="flex flex-wrap items-center gap-3">
                    <flux:heading size="lg">Detail Blokir IP</flux:heading>
                    @if($viewingBlock)
                        <flux:badge size="sm" :color="$viewingBlock->statusColor()">{{ $viewingBlock->statusLabel() }}</flux:badge>
                    @endif
                </div>

                @if($viewingBlock)
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1">
                            <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Alamat IP</span>
                            <p class="text-sm font-mono text-zinc-900 dark:text-zinc-100">{{ $viewingBlock->ip_address }}</p>
                        </div>

                        <div class="space-y-1">
                            <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Diblokir Oleh</span>
                            <p class="text-sm text-zinc-900 dark:text-zinc-100">
                                {{ $viewingBlock->blocked_by_name ?? $viewingBlock->blocker?->name ?? 'System' }}
                            </p>
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                            <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Alasan</span>
                            <p class="text-sm text-zinc-900 dark:text-zinc-100">{{ $viewingBlock->reason ?: '—' }}</p>
                        </div>

                        <div class="space-y-1">
                            <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Dibuat</span>
                            <p class="text-sm text-zinc-900 dark:text-zinc-100">{{ $viewingBlock->created_at->format('d M Y H:i:s') }}</p>
                        </div>

                        <div class="space-y-1">
                            <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Berakhir</span>
                            <p class="text-sm text-zinc-900 dark:text-zinc-100">
                                {{ $viewingBlock->blocked_until?->format('d M Y H:i:s') ?? 'Permanen' }}
                            </p>
                        </div>

                        <div class="space-y-1">
                            <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Jumlah Ditolak</span>
                            <p class="text-sm text-zinc-900 dark:text-zinc-100">{{ $viewingBlock->hits }}x</p>
                        </div>

                        <div class="space-y-1">
                            <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Terakhir Ditolak</span>
                            <p class="text-sm text-zinc-900 dark:text-zinc-100">
                                {{ $viewingBlock->last_hit_at?->format('d M Y H:i:s') ?? '—' }}
                            </p>
                        </div>
                    </div>
                @endif

                <div class="flex justify-end gap-3 pt-4">
                    <flux:button wire:click="closeViewModal" variant="ghost">Tutup</flux:button>
                </div>
            </div>
        </flux:modal>
    </div>
</flux:main>
