<?php

declare(strict_types=1);

namespace OCA\HcStickyNotes\Controller;

use OCA\HcStickyNotes\AppInfo\Application;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserManager;

class UserController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserManager $userManager,
        private IGroupManager $groupManager,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    #[NoAdminRequired]
    public function search(string $q = ''): DataResponse {
        $q = trim($q);
        // Zabránění plošnému výpisu účtů a skupin při prázdném hledání.
        if (mb_strlen(preg_replace('/[%_*?]/', '', $q)) < 2) {
            return new DataResponse(['users' => [], 'groups' => []]);
        }
        $q = mb_substr($q, 0, 64);

        $users = [];
        // IUserManager::search() works with an empty pattern and therefore
        // gives us a useful initial list when the picker is opened.
        foreach ($this->userManager->search($q, 20, 0) as $user) {
            $users[] = [
                'id' => $user->getUID(),
                'displayName' => $user->getDisplayName(),
            ];
        }

        $groups = [];
        foreach ($this->groupManager->search($q, 20) as $group) {
            $groups[] = [
                'id' => $group->getGID(),
                'displayName' => $group->getDisplayName(),
            ];
        }

        return new DataResponse([
            'users' => $users,
            'groups' => $groups,
        ]);
    }
}
