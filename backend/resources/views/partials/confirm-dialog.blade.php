<dialog id="confirm-dialog" class="modal" aria-labelledby="confirm-title">
    <div class="p-6">
        <h2 id="confirm-title" class="text-lg font-semibold">Please confirm</h2>
        <p class="mt-2 text-sm text-muted" data-confirm-message></p>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" class="btn btn-secondary" data-confirm-cancel>Cancel</button>
            <button type="button" class="btn btn-danger" data-confirm-ok>Confirm</button>
        </div>
    </div>
</dialog>
