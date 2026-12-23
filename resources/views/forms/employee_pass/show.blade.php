<div class="modal fade ep-modal" id="ep-pass-{{ $pass->id }}" tabindex="-1" role="dialog"
     aria-labelledby="ep-title-{{ $pass->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0">
            <div class="modal-header align-items-center">
                <h2 class="modal-title h5" id="ep-title-{{ $pass->id }}">Employee Pass</h2>
                <button type="button" class="btn-close btn-danger" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                @include('forms.employee_pass.pass', ['editing' => false])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline border btn-sm" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                    Print
                </button>
            </div>
        </div>
    </div>
</div>
