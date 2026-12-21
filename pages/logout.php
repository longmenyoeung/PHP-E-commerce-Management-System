<?php
if (!Auth::requireLogin()) {
    return;
}

if (!verify_csrf_request()) {
    redirect_to('/');
    return;
}

(new Auth())->logout();
flash('success', __('msg.signed_out'));
redirect_to('/');
