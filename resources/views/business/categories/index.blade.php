@extends('layouts.app')
@section('title', 'Categories & Subcategories')
@section('subtitle', 'Unlimited hierarchy — drag rows to reorder, toggle visibility, add nested subcategories')
@section('content')
<div class="page-header">
    <div><h1>Service Categories</h1><div class="lead-sm">{{ $categoryCount }} categor{{ $categoryCount === 1 ? 'y' : 'ies' }} · drag the handle to reorder</div></div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#catModal" data-mode="create"><i class="bi bi-plus-lg me-1"></i>Add Category</button>
</div>

<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0" id="catTable">
            <thead>
                <tr><th style="width:36px"></th><th>Category</th><th>Slug</th><th>Active</th><th>Visible</th><th>Order</th><th class="table-actions">Actions</th></tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                @php $cat = $row['category']; $depth = $row['depth']; @endphp
                <tr draggable="true" data-cat-id="{{ $cat->id }}"
                    data-name="{{ $cat->name }}" data-parent="{{ $cat->parent_id }}" data-description="{{ $cat->description }}"
                    data-icon="{{ $cat->icon }}" data-sort="{{ $cat->sort_order }}" data-active="{{ $cat->is_active ? '1' : '0' }}" data-visible="{{ $cat->is_visible ? '1' : '0' }}">
                    <td class="text-secondary" style="cursor:grab" title="Drag to reorder"><i class="bi bi-grip-vertical"></i></td>
                    <td>
                        <div class="d-flex align-items-center" style="padding-left: {{ $depth * 1.6 }}rem">
                            @if ($depth > 0)<i class="bi bi-arrow-return-right text-secondary me-2"></i>@endif
                            @if ($cat->image)<img src="{{ asset($cat->image) }}" alt="" class="rounded me-2" style="width:32px;height:32px;object-fit:cover">@endif
                            <div>
                                <div class="fw-semibold">{{ $cat->icon ? '' : '' }}<i class="bi {{ $cat->icon ?: 'bi-folder' }} me-1 text-primary"></i>{{ $cat->name }}</div>
                                @if ($cat->description)<div class="small text-secondary">{{ \Illuminate\Support\Str::limit($cat->description, 70) }}</div>@endif
                            </div>
                        </div>
                    </td>
                    <td class="small text-secondary">{{ $cat->slug }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.categories.toggle', $cat) }}">@csrf
                            <input type="hidden" name="field" value="is_active">
                            <button class="btn btn-sm {{ $cat->is_active ? 'btn-success' : 'btn-outline-secondary' }}" title="Toggle availability">{{ $cat->is_active ? 'Active' : 'Inactive' }}</button>
                        </form>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.categories.toggle', $cat) }}">@csrf
                            <input type="hidden" name="field" value="is_visible">
                            <button class="btn btn-sm {{ $cat->is_visible ? 'btn-primary' : 'btn-outline-secondary' }}" title="Toggle public visibility">{{ $cat->is_visible ? 'Visible' : 'Hidden' }}</button>
                        </form>
                    </td>
                    <td class="small">{{ $cat->sort_order }}</td>
                    <td class="table-actions">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#catModal" data-mode="edit" data-id="{{ $cat->id }}" data-name="{{ $cat->name }}" data-name-sw="{{ $cat->name_sw }}" data-description="{{ $cat->description }}" data-description-sw="{{ $cat->description_sw }}" data-icon="{{ $cat->icon }}" data-sort="{{ $cat->sort_order }}" data-active="{{ $cat->is_active ? '1' : '0' }}" data-visible="{{ $cat->is_visible ? '1' : '0' }}" data-has-image="{{ $cat->image ? '1' : '0' }}" data-action="{{ route('admin.categories.update', $cat) }}"><i class="bi bi-pencil"></i></button>
                        <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}" class="d-inline" data-confirm="Delete category '{{ $cat->name }}'? Historical submissions and jobs stay preserved.">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-diagram-3"></i><h5>No categories yet</h5><p class="mb-0">Create your first main category, then add unlimited subcategories underneath.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="catModal" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <form method="POST" id="catForm" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="catMethod" value="POST">
            <div class="modal-header"><h5 class="modal-title" id="catModalTitle">Add Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-5"><label class="form-label fw-semibold">Category name *</label><input name="name" id="cat_name" class="form-control" required maxlength="120"></div>
                    <div class="col-md-5"><label class="form-label fw-semibold">Name (Kiswahili)</label><input name="name_sw" id="cat_name_sw" class="form-control" maxlength="120" placeholder="Jina la kategoria kwa Kiswahili"></div>
                    <div class="col-md-5"><label class="form-label fw-semibold">Parent category</label>
                        <select name="parent_id" id="cat_parent" class="form-select">
                            <option value="">— Main category (top level) —</option>
                            @foreach ($parentOptions as $id => $label)
                                <option value="{{ $id }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Leaving blank creates a main category. Nest unlimited levels.</div>
                    </div>
                    <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" id="cat_description" class="form-control" rows="2"></textarea></div>
                    <div class="col-12"><label class="form-label fw-semibold">Description (Kiswahili)</label><textarea name="description_sw" id="cat_desc_sw" class="form-control" rows="2" placeholder="Maelezo kwa Kiswahili"></textarea></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Bootstrap icon class</label><input name="icon" id="cat_icon" class="form-control" placeholder="bi-printer"><div class="form-text">e.g. bi-printer, bi-globe, bi-phone</div></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Sort order</label><input type="number" name="sort_order" id="cat_sort" class="form-control" min="0" placeholder="Auto"></div>
                    <div class="col-md-4"><label class="form-label fw-semibold">Image / icon upload</label><input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp,.svg"></div>
                    <div class="col-12">
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="cat_active" checked><label class="form-check-label" for="cat_active">Active (available for requests)</label></div>
                        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="is_visible" value="1" id="cat_visible" checked><label class="form-check-label" for="cat_visible">Visible on public website</label></div>
                        <div class="form-check form-check-inline d-none" id="catRemoveImageWrap"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="cat_remove_image"><label class="form-check-label" for="cat_remove_image">Remove current image</label></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" id="catSubmit">Save category</button></div>
        </form>
    </div></div>
</div>
@endsection
@push('scripts')
<script>
(function () {
  var modal = document.getElementById('catModal');
  if (modal) {
    modal.addEventListener('show.bs.modal', function (e) {
      var btn = e.relatedTarget || {};
      var mode = btn.getAttribute('data-mode') || 'create';
      document.getElementById('catModalTitle').textContent = mode === 'edit' ? 'Edit Category' : 'Add Category';
      document.getElementById('catForm').action = mode === 'edit' ? btn.getAttribute('data-action') : @json(route('admin.categories.store'));
      document.getElementById('catMethod').value = mode === 'edit' ? 'PUT' : 'POST';
      document.getElementById('cat_name').value = mode === 'edit' ? btn.getAttribute('data-name') : '';
      var catNameSw = document.getElementById('cat_name_sw');
      if (catNameSw) catNameSw.value = mode === 'edit' ? (btn.getAttribute('data-name-sw') || '') : '';
      var catDescSw = document.getElementById('cat_desc_sw');
      if (catDescSw) catDescSw.value = mode === 'edit' ? (btn.getAttribute('data-description-sw') || '') : '';
      document.getElementById('cat_parent').value = mode === 'edit' ? (btn.getAttribute('data-parent') || '') : '';
      document.getElementById('cat_description').value = mode === 'edit' ? btn.getAttribute('data-description') : '';
      document.getElementById('cat_icon').value = mode === 'edit' ? btn.getAttribute('data-icon') : '';
      document.getElementById('cat_sort').value = mode === 'edit' ? btn.getAttribute('data-sort') : '';
      document.getElementById('cat_active').checked = mode === 'edit' ? btn.getAttribute('data-active') === '1' : true;
      document.getElementById('cat_visible').checked = mode === 'edit' ? btn.getAttribute('data-visible') === '1' : true;
      document.getElementById('catRemoveImageWrap').classList.toggle('d-none', !(mode === 'edit' && btn.getAttribute('data-has-image') === '1'));
      document.getElementById('cat_remove_image').checked = false;
      var opts = Array.prototype.slice.call(document.getElementById('cat_parent').options);
      var editingId = mode === 'edit' ? btn.getAttribute('data-id') : null;
      if (editingId) {
        // disable the category itself and its descendants from the parent list
        var rows = document.querySelectorAll('#catTable tbody tr');
        opts.forEach(function (o) { if (o.value === editingId) o.disabled = true; });
      }
    });
  }

  // Drag & drop reordering
  var tbody = document.querySelector('#catTable tbody');
  if (!tbody) return;
  var dragged = null;
  tbody.addEventListener('dragstart', function (e) {
    var tr = e.target.closest('tr[data-cat-id]');
    if (!tr) return;
    dragged = tr;
    e.dataTransfer.effectAllowed = 'move';
    try { e.dataTransfer.setData('text/plain', tr.getAttribute('data-cat-id')); } catch (err) {}
  });
  tbody.addEventListener('dragover', function (e) {
    if (!dragged) return;
    e.preventDefault();
    var tr = e.target.closest('tr[data-cat-id]');
    if (!tr || tr === dragged) return;
    var rect = tr.getBoundingClientRect();
    var after = (e.clientY - rect.top) > rect.height / 2;
    tbody.insertBefore(dragged, after ? tr.nextSibling : tr);
  });
  tbody.addEventListener('drop', function (e) {
    if (!dragged) return;
    e.preventDefault();
    var items = [];
    tbody.querySelectorAll('tr[data-cat-id]').forEach(function (tr, i) {
      items.push({ id: parseInt(tr.getAttribute('data-cat-id'), 10), sort_order: i });
    });
    fetch(@json(route('admin.categories.reorder')), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
      credentials: 'same-origin',
      body: JSON.stringify({ items: items })
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res.ok) { dragged = null; window.location.reload(); }
    }).catch(function () { dragged = null; });
  });
  tbody.addEventListener('dragend', function () { dragged = null; });
})();
</script>
@endpush
