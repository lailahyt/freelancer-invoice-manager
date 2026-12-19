{{-- Asks before logging out. The Logout buttons (sidebar and Settings) open this modal. --}}
<div class="modal fade" id="logout-confirm" tabindex="-1" aria-labelledby="logout-confirm-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('logout') }}" data-prevent-double-submit>
                @csrf

                <div class="modal-header">
                    <h2 class="modal-title h3" id="logout-confirm-title">Log out?</h2>
                </div>

                <div class="modal-body">
                    <p>You will need to sign in again to use your account.</p>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Log out</button>
                </div>
            </form>
        </div>
    </div>
</div>
