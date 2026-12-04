<div id="ctConfirmModal" class="ct-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="ctConfirmTitle" hidden>
    <div class="ct-modal">
        <h3 id="ctConfirmTitle">{{ __('app.confirm') }}</h3>
        <p data-confirm-body>{{ __('maritime.common.confirm_delete') }}</p>
        <div class="ct-m-actions" style="justify-content:flex-end;">
            <button type="button" class="ct-btn ct-btn-outline" data-confirm-cancel>{{ __('app.cancel') }}</button>
            <button type="button" class="ct-btn ct-btn-danger" data-confirm-proceed>{{ __('app.confirm') }}</button>
        </div>
    </div>
</div>
