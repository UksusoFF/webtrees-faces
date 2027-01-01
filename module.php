<?php

namespace UksusoFF\WebtreesModules\Faces;

if (defined('WT_MODULES_DIR')) {
    // This is a webtrees 2.x module. it cannot be used with webtrees 1.x. See README.md.
    return;
}

// This version needs webtrees 2.3. On older webtrees versions it stays switched off and tells
// administrators which version to install instead. See README.md.
if (version_compare(\Fisharebest\Webtrees\Webtrees::VERSION, '2.3.0-dev', '<')) {
    try {
        if (\Fisharebest\Webtrees\Auth::isAdmin()) {
            $message = 'Faces: this version needs webtrees 2.3 and has been switched off. For webtrees ' . \Fisharebest\Webtrees\Webtrees::VERSION . ', please install the version from README.md.';
            $pending = \Fisharebest\Webtrees\Session::get('flash_messages');

            if (!is_array($pending) || !in_array($message, array_column($pending, 'text'), true)) {
                \Fisharebest\Webtrees\FlashMessages::addMessage($message, 'warning');
            }
        }
    } catch (\Throwable $e) {
        // No session, e.g. on the command line.
    }

    return;
}

require_once __DIR__ . '/autoload.php';

return new Modules\FacesModule();
