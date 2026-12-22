<?php
if (!Auth::requireLogin()) {
    return;
}

if (!verifyCsrf()) {
    redirectTo('/');
    return;
}

(new Auth())->logout();
setFlash('success', lang('msg.signed_out'));
redirectTo('/');
