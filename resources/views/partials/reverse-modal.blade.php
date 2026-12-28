<div class="modal fade" id="reverseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="reverseForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-arrow-counterclockwise me-1"></i>{{ __('finance.reverse.title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('app.common.close') }}"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary" id="reverseSummary"></p>
                    <label class="form-label small fw-semibold" for="reverseReason">{{ __('finance.reverse.reason') }}</label>
                    <textarea name="reversal_reason" id="reverseReason" class="form-control" rows="2" maxlength="255" placeholder="{{ __('finance.reverse.reason_ph') }}"></textarea>
                    <div class="small text-secondary mt-2">{{ __('finance.reverse.confirm') }}</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('app.common.cancel') }}</button>
                    <button type="submit" class="btn btn-warning">{{ __('finance.reverse.submit') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@push('scripts')
<script>
(function () {
  var modal = document.getElementById('reverseModal');
  if (!modal) return;
  modal.addEventListener('show.bs.modal', function (e) {
    var btn = e.relatedTarget || {};
    var form = document.getElementById('reverseForm');
    if (form) form.action = btn.getAttribute('data-action') || '';
    var summary = document.getElementById('reverseSummary');
    if (summary) summary.textContent = btn.getAttribute('data-summary') || '';
    var reason = document.getElementById('reverseReason');
    if (reason) reason.value = '';
  });
})();
</script>
@endpush
