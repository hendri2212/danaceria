<div class="customer-management">
    <section class="panel customer-directory">
        <div class="section-heading">
            <div>
                <h2>Daftar customer</h2>
                <p>{{ $customers->total() }} akun ditemukan</p>
            </div><a class="text-link" href="{{ route('teller', ['view' => 'customers']) }}#customer-form"><x-icon
                    name="user" :size="16" />Tambah customer</a>
        </div>
        <form class="customer-search" action="{{ route('teller') }}" method="GET"><input type="hidden" name="view"
                value="customers">
            <div class="search-input"><x-icon name="search" :size="18" /><input type="search" name="q"
                    value="{{ $filters['q'] }}" placeholder="Cari nama atau email" aria-label="Cari customer"
                    maxlength="100"></div><button type="submit" class="primary-button">Cari</button>
            @if ($filters['q'] !== '')
                <a class="text-link" href="{{ route('teller', ['view' => 'customers']) }}">Reset</a>
            @endif
        </form>
        <div class="customer-records">
            @forelse($customers as $customer)
                <article class="customer-record">
                    <div class="customer-identity"><span
                            class="avatar">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                        <div>
                            <h3>{{ $customer->name }}</h3>
                            <p>{{ $customer->email }}</p>
                        </div>
                    </div>
                    <div class="customer-balance"><small>Saldo tabungan</small><strong>Rp
                            {{ number_format((int) $customer->total_in - (int) $customer->total_out, 0, ',', '.') }}</strong>
                    </div>
                    <div class="customer-record-actions"><a
                            href="{{ route('teller', ['view' => 'riwayat', 'user_id' => $customer->id]) }}"><x-icon
                                name="history" :size="15" />Riwayat</a><a
                            href="{{ route('teller', ['view' => 'transaksi', 'user_id' => $customer->id]) }}"><x-icon
                                name="transfer" :size="15" />Transaksi</a><a
                            href="{{ route('teller', ['view' => 'customers', 'edit' => $customer->id]) }}#customer-form"><x-icon
                                name="user" :size="15" />Edit data</a></div>
            </article>@empty<div class="empty-state"><span class="action-icon lavender"><x-icon
                            name="user" /></span>
                    <h3>{{ $filters['q'] ? 'Customer tidak ditemukan' : 'Belum ada customer' }}</h3>
                    <p>{{ $filters['q'] ? 'Coba cari dengan nama atau email lainnya.' : 'Gunakan formulir untuk membuat akun customer pertama.' }}
                    </p>
                </div>
            @endforelse
        </div>
        @include('teller-ui.pagination', ['paginator' => $customers])
    </section>
    <section class="panel customer-form-panel" id="customer-form"><span class="action-icon lavender"><x-icon
                name="user" /></span>
        <h2>{{ $editingCustomer ? 'Edit data customer' : 'Tambah customer' }}</h2>
        <p>{{ $editingCustomer ? 'Perbarui nama dan alamat email customer.' : 'Buat akun personal untuk customer baru.' }}
        </p>
        <form class="admin-form"
            action="{{ $editingCustomer ? route('teller.customers.update', $editingCustomer) : route('teller.customers.store') }}"
            method="POST">@csrf @if ($editingCustomer)
                @method('PUT')
            @endif
            <div class="admin-field">
                <label for="customer-name">Nama lengkap <span>*</span></label><input id="customer-name" name="name"
                    value="{{ old('name', $editingCustomer?->name) }}" required maxlength="255" autocomplete="off"
                    placeholder="Nama lengkap customer">
            </div>
            <div class="admin-field"><label for="customer-email">Alamat email <span>*</span></label><input
                    id="customer-email" type="email" name="email"
                    value="{{ old('email', $editingCustomer?->email) }}" required maxlength="255" autocomplete="off"
                    placeholder="nama@email.com"></div>
            @unless ($editingCustomer)
                <div class="admin-field"><label for="customer-password">Kata sandi awal <span>*</span></label><input
                        id="customer-password" type="password" name="password" required minlength="8" maxlength="72"
                        autocomplete="new-password"><small>Gunakan minimal 8 karakter.</small></div>
                <div class="admin-field"><label for="customer-password-confirmation">Konfirmasi kata sandi
                        <span>*</span></label><input id="customer-password-confirmation" type="password"
                        name="password_confirmation" required minlength="8" maxlength="72" autocomplete="new-password">
                </div>
            @endunless
            <div class="guide-note">
                <x-icon name="shield" :size="17" />
                <p>{{ $editingCustomer ? 'Perubahan data tidak mengubah saldo dan riwayat transaksi.' : 'Akun dibuat sebagai customer dengan saldo awal Rp 0.' }}
                </p>
            </div><button type="submit"
                class="primary-button full-width">{{ $editingCustomer ? 'Simpan perubahan' : 'Buat akun customer' }}<x-icon
                    name="arrow-right" :size="17" /></button>
            @if ($editingCustomer)
                <a class="text-link" href="{{ route('teller', ['view' => 'customers']) }}">Batal edit</a>
            @endif
        </form>
    </section>
</div>
