@extends('layouts.admin')

@section('title', 'Ürün Yönetimi')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Ürün Yönetimi</h2>
            <p class="text-muted mb-0">Ürünleri yönetin ve stok bilgilerini güncelleyin</p>
        </div>
        <button class="btn btn-primary d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#productForm">
            <i class="bi bi-plus-circle"></i> Yeni Ürün
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Ürün Ekleme Formu --}}
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-plus-circle text-primary me-2"></i>
                Yeni Ürün Ekle
            </h5>
            <button class="btn btn-outline-secondary btn-sm d-none d-md-block" type="button" data-bs-toggle="collapse"
                data-bs-target="#productForm">
                <i class="bi bi-chevron-down"></i>
            </button>
        </div>
        <div class="collapse" id="productForm">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        {{-- Temel Bilgiler --}}
                        <div class="col-12">
                            <h6 class="text-muted mb-3">
                                <i class="bi bi-info-circle me-1"></i>
                                Temel Bilgiler
                            </h6>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Ürün Adı <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Ürün adını giriniz" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Fiyat (₺) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">₺</span>
                                <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00"
                                    required>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Kategori</label>
                            <select name="category_id" class="form-select">
                                <option value="">Kategori seçiniz</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Ürün Görseli</label>
                            <input type="file"
                                name="image"
                                id="image"
                                class="form-control"
                                accept="image/*">

                            <div id="imagePreviewWrap" class="mt-2 d-none">
                                <img id="imagePreview" src="" alt="Önizleme" class="rounded border" style="max-height:120px">
                                <button type="button" id="clearImagePreview" class="btn btn-sm btn-outline-secondary ms-2">
                                    Önizlemeyi Temizle
                                </button>
                            </div>
                            <small class="form-text text-muted">JPEG/PNG/WEBP, en fazla 2MB.</small>
                        </div>


                        {{-- Stok Yönetimi --}}
                        <div class="col-12 mt-4">
                            <h6 class="text-muted mb-3">
                                <i class="bi bi-boxes me-1"></i>
                                Stok Yönetimi
                            </h6>
                        </div>

                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Başlangıç Stok Miktarı</label>
                                <div class="input-group">
                                    <input type="number" name="stock_quantity" class="form-control" placeholder="100"
                                        min="0" required>
                                    <span class="input-group-text">adet</span>
                                </div>
                                <small class="form-text text-muted">Başlangıç stok miktarı</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Minimum Stok Seviyesi</label>
                                <div class="input-group">
                                    <input type="number" name="min_stock_level" class="form-control" placeholder="10"
                                        min="0" required>
                                    <span class="input-group-text">adet</span>
                                </div>
                                <small class="form-text text-muted">Kritik stok eşiği</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Maksimum Stok Kapasitesi</label>
                                <div class="input-group">
                                    <input type="number" name="max_stock_level" class="form-control" placeholder="1000"
                                        min="0" required>
                                    <span class="input-group-text">adet</span>
                                </div>
                                <small class="form-text text-muted">Maksimum stok kapasitesi</small>
                            </div>
                        </div>

                        {{-- Ek Bilgiler --}}
                        <div class="col-12 mt-4">
                            <h6 class="text-muted mb-3">
                                <i class="bi bi-gear me-1"></i>
                                Ek Ayarlar
                            </h6>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Açıklama</label>
                            <textarea name="description" class="form-control" rows="3"
                                placeholder="Ürün açıklaması (isteğe bağlı)"></textarea>
                        </div>


                        <div class="col-md-6">
                            <label class="form-label">Durum</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked>
                                <label class="form-check-label" for="isActive">
                                    Ürün aktif olsun
                                </label>
                            </div>
                            <div class="form-text">Aktif ürünler menüde görüntülenir</div>
                        </div>

                        <div class="col-12">
                            <hr class="my-3">
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-outline-secondary" onclick="resetForm()">
                                    <i class="bi bi-arrow-clockwise me-1"></i>
                                    Temizle
                                </button>
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-plus-circle me-1"></i>
                                    Ürün Ekle
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    {{-- ✅ TABLO-İÇİ HEADER / TOOLBAR (Siparişler görünümü gibi) --}}
                    <tr class="table-toolbar-row table-light">
                        <th colspan="9" class="p-0">
                            <div class="d-flex align-items-center justify-content-between gap-2 p-2 p-md-3">
                                <h5 class="mb-0 d-flex align-items-center gap-2">
                                    <i class="bi bi-list-ul text-primary"></i>
                                    Ürünler
                                </h5>

                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    {{-- Arama + Filtreler (mevcut formun aynen taşındı) --}}
                                    <form class="row row-cols-lg-auto g-2 align-items-center" method="get"
                                        action="{{ route('admin.products.index') }}">
                                        {{-- Arama --}}
                                        <div class="col-12">
                                            <div class="input-group input-group-sm">
                                                <input type="text" name="q" value="{{ request('q') }}" class="form-control"
                                                    placeholder="Ürün adı / açıklama ara...">
                                                <button class="btn btn-primary" type="submit">
                                                    <i class="bi bi-search"></i>
                                                </button>
                                            </div>
                                        </div>

                                        {{-- Kategori --}}
                                        <div class="col-12">
                                            <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option value="">Tüm Kategoriler</option>
                                                @foreach($categories as $cat)
                                                    <option value="{{ $cat->id }}" @selected((string) request('category') === (string) $cat->id)>
                                                        {{ $cat->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        {{-- Durum --}}
                                        <div class="col-12">
                                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option value="">Tüm Durumlar</option>
                                                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                                                <option value="inactive" @selected(request('status') === 'inactive')>Pasif</option>
                                                <option value="low_stock" @selected(request('status') === 'low_stock')>Düşük Stok</option>
                                            </select>
                                        </div>

                                        {{-- Temizle (filtre varsa) --}}
                                        @if(request()->filled('q') || request()->filled('category') || request()->filled('status'))
                                            <div class="col-12">
                                                <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary">
                                                    Temizle
                                                </a>
                                            </div>
                                        @endif
                                    </form>

                                    {{-- Yenile --}}
                                    <button class="btn btn-outline-primary btn-sm" onclick="refreshProducts()">
                                        <i class="bi bi-arrow-clockwise"></i>
                                        <span class="d-none d-md-inline ms-1">Yenile</span>
                                    </button>

                                    {{-- Tümünü Seç (Siparişler başlığındaki gibi sağda) --}}
                                    <div class="form-check ms-1">
                                        <input class="form-check-input" type="checkbox" id="select-all-products">
                                        <label class="form-check-label" for="select-all-products">Tümünü Seç</label>
                                    </div>
                                </div>
                            </div>
                        </th>
                    </tr>

                    {{-- ✅ Standart kolon başlıkları --}}
                    <tr class="table-light align-middle">
                        <th width="60">#</th>
                        <th>Ürün</th>
                        <th class="d-none d-md-table-cell">Kategori</th>
                        <th>Fiyat</th>
                        <th>Stok</th>
                        <th class="d-none d-lg-table-cell">Min. Stok</th>
                        <th class="d-none d-xl-table-cell">Max. Stok</th>
                        <th class="d-none d-md-table-cell">Durum</th>
                        <th width="120">İşlemler</th>
                    </tr>
                </thead>


                <tbody>
                    @forelse($products as $p)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="checkbox"
                                        class="form-check-input product-row-check"
                                        name="selected[]"
                                        value="{{ $p->id }}">
                                    <small class="text-muted">{{ $products->firstItem() + $loop->index }}</small>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <h6 class="mb-0">{{ $p->name }}</h6>
                                    @if($p->description)
                                        <small class="text-muted d-none d-md-block">{{ Str::limit($p->description, 30) }}</small>
                                    @endif
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                @if($p->category)
                                    <span class="badge bg-secondary">{{ $p->category->name }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="fw-bold">₺{{ number_format($p->price, 2) }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <span class="fw-bold me-2">{{ $p->stock_quantity ?? $p->stock ?? 0 }}</span>
                                    <small class="text-muted me-2">/{{ $p->max_stock_level ?? 1000 }}</small>
                                    @php
                                        $currentStock = $p->stock_quantity ?? $p->stock ?? 0;
                                        $minStock = $p->min_stock_level ?? $p->low_stock_threshold ?? 0;
                                    @endphp
                                    @if($minStock > 0 && $currentStock <= $minStock)
                                        <span class="badge bg-warning text-dark">
                                            <i class="bi bi-exclamation-triangle"></i>
                                            Düşük
                                        </span>
                                    @elseif($currentStock == 0)
                                        <span class="badge bg-danger">
                                            <i class="bi bi-x-circle"></i>
                                            Bitti
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="d-none d-lg-table-cell text-muted">
                                {{ $p->min_stock_level ?? $p->low_stock_threshold ?? 0 }}
                            </td>
                            <td class="d-none d-xl-table-cell text-muted">
                                {{ $p->max_stock_level ?? 1000 }}
                            </td>
                            <td class="d-none d-md-table-cell">
                                @if($p->is_active)
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle"></i>
                                        Aktif
                                    </span>
                                @else
                                    <span class="badge bg-secondary">
                                        <i class="bi bi-pause-circle"></i>
                                        Pasif
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary" onclick="editProduct({{ $p->id }})"
                                        title="Düzenle">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    @if($p->is_active)
                                        <form method="POST" action="{{ route('admin.products.deactivate', $p->id) }}"
                                            class="d-inline">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-outline-warning" type="submit" title="Pasifleştir">
                                                <i class="bi bi-pause"></i>
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.products.activate', $p->id) }}"
                                            class="d-inline">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-outline-success" type="submit" title="Aktifleştir">
                                                <i class="bi bi-play"></i>
                                            </button>
                                        </form>
                                    @endif

                                    <button type="button" class="btn btn-outline-danger" onclick="deleteProduct({{ $p->id }})"
                                        title="Sil">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="bi bi-box-seam fs-1 text-muted"></i>
                                <p class="text-muted mt-2 mb-0">Henüz ürün eklenmemiş</p>
                                <small class="text-muted">Yukarıdaki formu kullanarak yeni ürün ekleyebilirsiniz</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if(method_exists($products, 'hasPages') && $products->hasPages())
        <div class="card-footer d-flex justify-content-center">
            <div class="pagination-wrapper">
                {{ $products->links('pagination::bootstrap-4') }}
            </div>
        </div>
    @endif
    </div>

    {{-- Ürün Düzenleme Modal --}}
    <div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProductModalLabel">
                        <i class="bi bi-pencil-square text-primary me-2"></i>
                        Ürün Düzenle
                    </h5>
                    <button type="button" class="btn-close" onclick="closeEditModal()" aria-label="Close"></button>
                </div>
                <form id="editProductForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="row g-3">
                            {{-- Temel Bilgiler --}}
                            <div class="col-12">
                                <h6 class="text-muted mb-3">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Temel Bilgiler
                                </h6>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Ürün Adı <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="edit_name" class="form-control" required>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Fiyat (₺) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">₺</span>
                                    <input type="number" step="0.01" name="price" id="edit_price" class="form-control"
                                        required>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Kategori</label>
                                <select name="category_id" id="edit_category_id" class="form-select">
                                    <option value="">Kategori seçiniz</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Stok Yönetimi --}}
                            <div class="col-12 mt-4">
                                <h6 class="text-muted mb-3">
                                    <i class="bi bi-boxes me-1"></i>
                                    Stok Yönetimi
                                </h6>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Stok Miktarı</label>
                                <div class="input-group">
                                    <input type="number" name="stock_quantity" id="edit_stock_quantity" class="form-control"
                                        min="0" required>
                                    <span class="input-group-text">adet</span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Min. Stok Seviyesi</label>
                                <div class="input-group">
                                    <input type="number" name="min_stock_level" id="edit_min_stock_level"
                                        class="form-control" min="0" required>
                                    <span class="input-group-text">adet</span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Max. Stok Kapasitesi</label>
                                <div class="input-group">
                                    <input type="number" name="max_stock_level" id="edit_max_stock_level"
                                        class="form-control" min="0" required>
                                    <span class="input-group-text">adet</span>
                                </div>
                            </div>

                            {{-- Ek Bilgiler --}}
                            <div class="col-12 mt-4">
                                <h6 class="text-muted mb-3">
                                    <i class="bi bi-gear me-1"></i>
                                    Ek Ayarlar
                                </h6>
                            </div>

                            <!-- ✅ EDIT MODAL: Görsel alanı + önizleme -->
                            <div class="col-md-6">
                            <label class="form-label">Ürün Görseli</label>
                            <input type="file"
                                    name="image"
                                    id="edit_image"
                                    class="form-control"
                                    accept="image/*">

                            <!-- temizleme backend'e bildirilsin -->
                            <input type="hidden" name="remove_image" id="edit_remove_image" value="0">

                            <!-- Önizleme kutusu -->
                            <div id="editImagePreviewWrap" class="mt-2 d-none">
                                <img id="editImagePreview" src="" alt="Önizleme"
                                    class="rounded border" style="max-height:120px">
                                <button type="button" id="clearEditImagePreview"
                                        class="btn btn-sm btn-outline-secondary ms-2">
                                Önizlemeyi Temizle
                                </button>
                            </div>
                            </div>


                            <div class="col-md-6">
                                <label class="form-label">Açıklama</label>
                                <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                            </div>


                            <div class="col-md-6">
                                <label class="form-label">Durum</label>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="edit_is_active">
                                    <label class="form-check-label" for="edit_is_active">
                                        Ürün aktif olsun
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeEditModal()">
                            <i class="bi bi-x-circle me-1"></i>
                            İptal
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-1"></i>
                            Güncelle
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Form temizleme
        function resetForm() {
            document.querySelector('#productForm form').reset();
            // Varsayılan değerleri geri yükle
            document.querySelector('input[name="stock_quantity"]').value = '100';
            document.querySelector('input[name="min_stock_level"]').value = '10';
            document.querySelector('input[name="max_stock_level"]').value = '1000';
            document.querySelector('input[name="is_active"]').checked = true;
        }

        // Modal kapatma fonksiyonu
        function closeEditModal() {
            const modalElement = document.getElementById('editProductModal');
            const backdrop = document.getElementById('modal-backdrop');

            if (modalElement) {
                modalElement.style.display = 'none';
                modalElement.classList.remove('show');
                document.body.classList.remove('modal-open');
            }

            if (backdrop) {
                backdrop.remove();
            }
        }

        // Ürün listesini yenile
        function refreshProducts() {
            location.reload();
        }

        // Ürün düzenle
        function editProduct(productId) {
            console.log('editProduct called with ID:', productId);

            // Modal'ı direkt göster
            const modalElement = document.getElementById('editProductModal');
            if (modalElement) {
                modalElement.style.display = 'block';
                modalElement.classList.add('show');
                document.body.classList.add('modal-open');

                // Backdrop ekle
                const backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                backdrop.id = 'modal-backdrop';
                document.body.appendChild(backdrop);
            } else {
                console.error('Modal element bulunamadı!');
                return;
            }

            // Ürün bilgilerini getir
            fetch(`/admin/products/${productId}`)
                .then(response => {
                    console.log('Response status:', response.status);
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(product => {
                    console.log('Product data:', product);

                    // Form alanlarını doldur
                    const nameInput = document.getElementById('edit_name');
                    const priceInput = document.getElementById('edit_price');
                    const categorySelect = document.getElementById('edit_category_id');
                    const stockInput = document.getElementById('edit_stock_quantity');
                    const minStockInput = document.getElementById('edit_min_stock_level');
                    const maxStockInput = document.getElementById('edit_max_stock_level');
                    const descriptionInput = document.getElementById('edit_description');
                    const activeInput = document.getElementById('edit_is_active');

                    // --- Mevcut görsel önizleme (varsa) ---
                    const editImg = document.getElementById('editImagePreview');
                    const editWrap = document.getElementById('editImagePreviewWrap');
                    const removeHidden = document.getElementById('edit_remove_image');

                    if (product.image_url) {
                        editImg.src = product.image_url;
                        editWrap.classList.remove('d-none');
                        if (removeHidden) removeHidden.value = '0';
                    } else {
                        editImg.src = '';
                        editWrap.classList.add('d-none');
                        if (removeHidden) removeHidden.value = '0';
                    }


                    if (nameInput) nameInput.value = product.name || '';
                    if (priceInput) priceInput.value = product.price || '';
                    if (categorySelect) categorySelect.value = product.category_id || '';
                    if (stockInput) stockInput.value = product.stock_quantity || 0;
                    if (minStockInput) minStockInput.value = product.min_stock_level || 0;
                    if (maxStockInput) maxStockInput.value = product.max_stock_level || 0;
                    if (descriptionInput) descriptionInput.value = product.description || '';
                    if (activeInput) activeInput.checked = product.is_active == 1;


                    // Form action'ını güncelle
                    const form = document.getElementById('editProductForm');
                    if (form) {
                        form.action = `/admin/products/${productId}`;
                        console.log('Form action set to:', form.action);
                    }

                    // Form alanları doldurulduktan sonra modal zaten açık
                })
                .catch(error => {
                    console.error('Ürün bilgileri alınırken hata:', error);
                    alert('Ürün bilgileri alınırken bir hata oluştu: ' + error.message);
                });

            // --- Mevcut görsel önizleme (varsa) ---
            const editImg = document.getElementById('editImagePreview');
            const editWrap = document.getElementById('editImagePreviewWrap');
            const removeHidden = document.getElementById('edit_remove_image');

            if (editImg && editWrap) {
                if (product.image_url) {
                    editImg.src = product.image_url;
                    editWrap.classList.remove('d-none');
                    if (removeHidden) removeHidden.value = '0';
                } else {
                    editImg.src = '';
                    editWrap.classList.add('d-none');
                    if (removeHidden) removeHidden.value = '0';
                }
            }


        }

        // Ürün sil
        function deleteProduct(productId) {
            if (confirm('Bu ürünü silmek istediğinizden emin misiniz?\n\nBu işlem geri alınamaz.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/admin/products/${productId}`;

                const csrfToken = document.createElement('input');
                csrfToken.type = 'hidden';
                csrfToken.name = '_token';
                csrfToken.value = '{{ csrf_token() }}';

                const methodField = document.createElement('input');
                methodField.type = 'hidden';
                methodField.name = '_method';
                methodField.value = 'DELETE';

                form.appendChild(csrfToken);
                form.appendChild(methodField);
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function bindImagePreview({inputId, imgId, wrapId, clearBtnId, removeHiddenId}) {
            const input = document.getElementById(inputId);
            const img   = document.getElementById(imgId);
            const wrap  = document.getElementById(wrapId);
            const clear = document.getElementById(clearBtnId);
            const removeHidden = removeHiddenId ? document.getElementById(removeHiddenId) : null;

            if (!input || !img || !wrap || !clear) return; // elemanlar yoksa sessizce çık

            input.addEventListener('change', () => {
                const file = input.files && input.files[0];
                if (!file) return;

                if (!file.type.startsWith('image/')) {
                alert('Lütfen bir resim dosyası seçin.');
                input.value = '';
                return;
                }

                const reader = new FileReader();
                reader.onload = e => {
                img.src = e.target.result;
                wrap.classList.remove('d-none');
                if (removeHidden) removeHidden.value = '0'; // edit modunda "silme" iptal
                };
                reader.readAsDataURL(file);
            });

            clear.addEventListener('click', () => {
                img.src = '';
                wrap.classList.add('d-none');
                input.value = '';
                if (removeHidden) removeHidden.value = '1'; // edit modunda "sil" işareti
            });
        }

        // Form validation
        document.addEventListener('DOMContentLoaded', function () {
            console.log('DOM Content Loaded');

            const form = document.querySelector('#productForm form');
            const editForm = document.getElementById('editProductForm');

            console.log('Form elements found:', {
                form: !!form,
                editForm: !!editForm
            });

            if (form) {
                form.addEventListener('submit', function (e) {
                    const stockQuantity = parseInt(document.querySelector('input[name="stock_quantity"]').value) || 0;
                    const minStock = parseInt(document.querySelector('input[name="min_stock_level"]').value) || 0;
                    const maxStock = parseInt(document.querySelector('input[name="max_stock_level"]').value) || 0;

                    if (minStock > stockQuantity) {
                        e.preventDefault();
                        alert('Minimum stok seviyesi, başlangıç stok miktarından büyük olamaz!');
                        return false;
                    }

                    if (maxStock < stockQuantity) {
                        e.preventDefault();
                        alert('Maksimum stok seviyesi, başlangıç stok miktarından küçük olamaz!');
                        return false;
                    }

                    if (minStock >= maxStock) {
                        e.preventDefault();
                        alert('Minimum stok seviyesi, maksimum stok seviyesinden küçük olmalıdır!');
                        return false;
                    }
                });
            }

            // Düzenleme formu validation ve submit
            if (editForm) {
                editForm.addEventListener('submit', function (e) {
                    console.log('Edit form submitted'); // Debug

                    const stockQuantity = parseInt(document.getElementById('edit_stock_quantity').value) || 0;
                    const minStock = parseInt(document.getElementById('edit_min_stock_level').value) || 0;
                    const maxStock = parseInt(document.getElementById('edit_max_stock_level').value) || 0;

                    if (minStock > stockQuantity) {
                        e.preventDefault();
                        alert('Minimum stok seviyesi, mevcut stok miktarından büyük olamaz!');
                        return false;
                    }

                    if (maxStock < stockQuantity) {
                        e.preventDefault();
                        alert('Maksimum stok seviyesi, mevcut stok miktarından küçük olamaz!');
                        return false;
                    }

                    if (minStock >= maxStock) {
                        e.preventDefault();
                        alert('Minimum stok seviyesi, maksimum stok seviyesinden küçük olmalıdır!');
                        return false;
                    }

                    // Form action kontrolü
                    if (!this.action || this.action.includes('undefined')) {
                        e.preventDefault();
                        alert('Form action URL\'si ayarlanmamış. Lütfen sayfayı yenileyin.');
                        return false;
                    }

                    console.log('Form action:', this.action); // Debug
                });
            }
            // --- Tümünü Seç (master) & satırlar ---
            const selectAll = document.getElementById('select-all-products');

            function rowChecks() {
                return Array.from(document.querySelectorAll('.product-row-check'));
            }

            function refreshSelectAllState() {
                const checks = rowChecks();
                const total = checks.length;
                const checked = checks.filter(c => c.checked).length;

                if (!selectAll) return;
                selectAll.checked = total > 0 && checked === total;
                selectAll.indeterminate = checked > 0 && checked < total;
            }

            // Master -> Rows
            selectAll?.addEventListener('change', (e) => {
                rowChecks().forEach(c => { c.checked = e.target.checked; });
                refreshSelectAllState();
            });

            // Rows -> Master (indeterminate)
            document.addEventListener('change', (e) => {
                if (e.target.classList?.contains('product-row-check')) {
                    refreshSelectAllState();
                }
            });

            refreshSelectAllState();

            // Yeni ürün formu için
            bindImagePreview({
            inputId: 'image',
            imgId: 'imagePreview',
            wrapId: 'imagePreviewWrap',
            clearBtnId: 'clearImagePreview'
            });

            // Edit modal için
            bindImagePreview({
            inputId: 'edit_image',
            imgId: 'editImagePreview',
            wrapId: 'editImagePreviewWrap',
            clearBtnId: 'clearEditImagePreview',
            removeHiddenId: 'edit_remove_image'
            });


        });

        function bindImagePreview({inputId, imgId, wrapId, clearBtnId, removeHiddenId}) {
            const input = document.getElementById(inputId);
            const img   = document.getElementById(imgId);
            const wrap  = document.getElementById(wrapId);
            const clear = document.getElementById(clearBtnId);
            const removeHidden = removeHiddenId ? document.getElementById(removeHiddenId) : null;

            if (!input || !img || !wrap || !clear) return;

            input.addEventListener('change', () => {
                const file = input.files && input.files[0];
                if (!file) return;

                // Basit tür kontrolü
                if (!file.type.startsWith('image/')) {
                    alert('Lütfen bir resim dosyası seçin.');
                    input.value = '';
                    return;
                }

                // Otomatik önizleme
                const reader = new FileReader();
                reader.onload = e => {
                    img.src = e.target.result;
                    wrap.classList.remove('d-none');
                    if (removeHidden) removeHidden.value = '0'; // yeni dosya seçildi
                };
                reader.readAsDataURL(file);
            });

            clear.addEventListener('click', () => {
                img.src = '';
                wrap.classList.add('d-none');
                input.value = ''; // input’u sıfırla
                if (removeHidden) removeHidden.value = '1'; // backend’e sil anlamına gelsin (edit ekranı)
            });
        }

        // --- Form (Yeni ürün) ---
        bindImagePreview({
            inputId: 'image',
            imgId: 'imagePreview',
            wrapId: 'imagePreviewWrap',
            clearBtnId: 'clearImagePreview'
        });

        // --- Edit Modal ---
        bindImagePreview({
            inputId: 'edit_image',
            imgId: 'editImagePreview',
            wrapId: 'editImagePreviewWrap',
            clearBtnId: 'clearEditImagePreview',
            removeHiddenId: 'edit_remove_image'
        });
    </script>
@endpush