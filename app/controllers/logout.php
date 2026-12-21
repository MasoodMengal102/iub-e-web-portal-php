<?php
// Logout: clear the authenticated user from the session (flash messages are
// kept so the confirmation can be shown on the landing page).
if (current_user()) {
    log_activity('USER_LOGOUT', 'User logged out');
    unset($_SESSION['user']);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    flash('You have been logged out successfully.', 'info');
}
redirect('landing');
exit;
