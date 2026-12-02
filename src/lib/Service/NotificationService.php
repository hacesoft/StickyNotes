<?php

declare(strict_types=1);

namespace OCA\HcStickyNotes\Service;

use OCA\HcStickyNotes\AppInfo\Application;
use OCA\HcStickyNotes\Db\Note;
use OCA\HcStickyNotes\Db\ShareMapper;
use OCP\Http\Client\IClientService;
use OCP\IConfig;
use OCP\IGroupManager;
use OCP\IURLGenerator;
use OCP\Notification\IManager as NotificationManager;
use OCP\Security\ICrypto;
use Psr\Log\LoggerInterface;

class NotificationService {
    public const EVENT_ASSIGNED_USER = 'assigned_user';
    public const EVENT_ASSIGNED_GROUP = 'assigned_group';
    public const EVENT_SHARED = 'shared';
    public const EVENT_TASK_COMPLETED = 'task_completed';
    public const EVENT_TASK_REOPENED = 'task_reopened';
    public const EVENT_DUE_24H = 'due_24h';
    public const EVENT_DUE_1H = 'due_1h';
    public const EVENT_DUE_NOW = 'due_now';

    public function __construct(
        private IConfig $config,
        private NotificationManager $notificationManager,
        private IClientService $clientService,
        private IURLGenerator $url,
        private ICrypto $crypto,
        private IGroupManager $groupManager,
        private LoggerInterface $logger,
        private ShareMapper $shareMapper,
    ) {}

    public function defaultEvents(): array {
        return [
            self::EVENT_ASSIGNED_USER => true,
            self::EVENT_ASSIGNED_GROUP => true,
            self::EVENT_SHARED => true,
            self::EVENT_TASK_COMPLETED => true,
            self::EVENT_TASK_REOPENED => true,
            self::EVENT_DUE_24H => true,
            self::EVENT_DUE_1H => true,
            self::EVENT_DUE_NOW => true,
        ];
    }

    public function getPreferences(string $uid, bool $includeToken = false): array {
        $events = $this->defaultEvents();
        $stored = json_decode($this->config->getUserValue($uid, Application::APP_ID, 'notify_events', '{}'), true);
        if (is_array($stored)) {
            foreach ($events as $key => $default) {
                if (array_key_exists($key, $stored)) $events[$key] = (bool)$stored[$key];
            }
        }
        $token = '';
        if ($includeToken) {
            $encrypted = $this->config->getUserValue($uid, Application::APP_ID, 'ntfy_token', '');
            if ($encrypted !== '') {
                try { $token = $this->crypto->decrypt($encrypted); } catch (\Throwable) { $token = ''; }
            }
        }
        return [
            'nextcloudEnabled' => $this->config->getUserValue($uid, Application::APP_ID, 'notify_nextcloud', '1') === '1',
            'ntfyEnabled' => $this->config->getUserValue($uid, Application::APP_ID, 'notify_ntfy', '0') === '1',
            'ntfyServer' => $this->config->getUserValue($uid, Application::APP_ID, 'ntfy_server', 'https://ntfy.sh'),
            'ntfyTopic' => $this->config->getUserValue($uid, Application::APP_ID, 'ntfy_topic', ''),
            'ntfyToken' => $token,
            'events' => $events,
        ];
    }

    /**
     * Kontrola nastavení před jeho uložením. Používá se také při odesílání,
     * aby historicky uložené tokeny nikdy neodešly přes nešifrovaný HTTP.
     */
    public function validatePreferences(string $uid, bool $ntfyEnabled, string $ntfyServer, string $ntfyTopic, ?string $ntfyToken): void {
        $server = rtrim(trim($ntfyServer), '/');
        if ($server === '') $server = 'https://ntfy.sh';
        $topic = trim($ntfyTopic);
        $storedToken = $this->config->getUserValue($uid, Application::APP_ID, 'ntfy_token', '');
        $hasToken = $ntfyToken === null ? $storedToken !== '' : trim($ntfyToken) !== '';
        if ($ntfyToken !== null && (strlen($ntfyToken) > 4096 || preg_match('/[\x00-\x1F\x7F]/', $ntfyToken))) {
            throw new \InvalidArgumentException('Invalid ntfy token');
        }
        $this->validateTarget($server, $topic, $hasToken && $ntfyEnabled);
    }

    /** Kontrola cílové URL a hlaviček i před samotným HTTP požadavkem. */
    private function validateTarget(string $server, string $topic, bool $hasToken): void {
        if (strlen($server) > 2048 || preg_match('/[\x00-\x20\x7F]/', $server)) {
            throw new \InvalidArgumentException('Invalid ntfy server URL');
        }
        $url = parse_url($server);
        $scheme = is_array($url) ? strtolower((string)($url['scheme'] ?? '')) : '';
        if (!is_array($url) || !in_array($scheme, ['http', 'https'], true)
            || empty($url['host']) || isset($url['user']) || isset($url['pass'])
            || isset($url['query']) || isset($url['fragment'])) {
            throw new \InvalidArgumentException('Invalid ntfy server URL');
        }
        if ($hasToken && $scheme !== 'https') {
            throw new \InvalidArgumentException('ntfy with an authorization token requires HTTPS');
        }
        if (strlen($topic) > 128 || ($topic !== '' && !preg_match('/^[\p{L}\p{N}._~-]+$/uD', $topic))) {
            throw new \InvalidArgumentException('Invalid ntfy topic');
        }
    }

    public function savePreferences(string $uid, bool $nextcloudEnabled, bool $ntfyEnabled, string $ntfyServer, string $ntfyTopic, ?string $ntfyToken, array $events): array {
        $ntfyServer = rtrim(trim($ntfyServer), '/');
        if ($ntfyServer === '') $ntfyServer = 'https://ntfy.sh';
        $ntfyTopic = trim($ntfyTopic);
        $this->validatePreferences($uid, $ntfyEnabled, $ntfyServer, $ntfyTopic, $ntfyToken);
        $cleanEvents = $this->defaultEvents();
        foreach ($cleanEvents as $key => $default) $cleanEvents[$key] = array_key_exists($key, $events) ? (bool)$events[$key] : $default;
        $this->config->setUserValue($uid, Application::APP_ID, 'notify_nextcloud', $nextcloudEnabled ? '1' : '0');
        $this->config->setUserValue($uid, Application::APP_ID, 'notify_ntfy', $ntfyEnabled ? '1' : '0');
        $this->config->setUserValue($uid, Application::APP_ID, 'ntfy_server', $ntfyServer);
        $this->config->setUserValue($uid, Application::APP_ID, 'ntfy_topic', $ntfyTopic);
        $this->config->setUserValue($uid, Application::APP_ID, 'notify_events', json_encode($cleanEvents, JSON_THROW_ON_ERROR));
        if ($ntfyToken !== null) {
            $ntfyToken = trim($ntfyToken);
            $this->config->setUserValue($uid, Application::APP_ID, 'ntfy_token', $ntfyToken === '' ? '' : $this->crypto->encrypt($ntfyToken));
        }
        return $this->getPreferences($uid, false);
    }

    public function recipientsForAssignment(Note $note): array {
        return $this->recipientsForTarget($note->getAssignedUid());
    }

    public function recipientsForTarget(?string $target): array {
        if ($target === null || $target === '') return [];
        if (str_starts_with($target, 'group:')) {
            $group = $this->groupManager->get(substr($target, 6));
            if ($group === null) return [];
            return array_values(array_map(static fn($u) => $u->getUID(), $group->getUsers()));
        }
        return [$target];
    }

    public function recipientsForDue(Note $note): array {
        $recipients = $this->recipientsForAssignment($note);
        foreach ($this->shareMapper->assignmentTargets((int)$note->getId()) as $target) {
            array_push($recipients, ...$this->recipientsForTarget($target));
        }
        $recipients = array_values(array_unique($recipients));
        return $recipients === [] ? [$note->getOwnerUid()] : $recipients;
    }

    public function send(Note $note, string $uid, string $event, string $actorUid = ''): bool {
        $prefs = $this->getPreferences($uid, true);
        if (!(bool)($prefs['events'][$event] ?? false)) return false;
        if (!$prefs['nextcloudEnabled'] && !$prefs['ntfyEnabled']) return false;
        [$subject, $params, $ntfyTitle, $ntfyBody, $tags, $priority] = $this->message($note, $event, $actorUid);
        $sent = false;
        if ($prefs['nextcloudEnabled']) {
            try {
                $n = $this->notificationManager->createNotification();
                $link = $this->noteLink($note);
                $openAction = $n->createAction();
                $openAction->setLabel('open_note')->setLink($link, 'GET');
                $n->setApp(Application::APP_ID)
                    ->setUser($uid)
                    ->setDateTime(new \DateTime())
                    ->setObject('note', (string)$note->getId())
                    ->setSubject($subject, $params)
                    ->setLink($link)
                    ->addAction($openAction);
                $this->notificationManager->notify($n);
                $sent = true;
            } catch (\Throwable $e) {
                $this->logger->warning('Sticky Notes Nextcloud notification failed', ['exception' => $e, 'uid' => $uid, 'event' => $event]);
            }
        }
        if ($prefs['ntfyEnabled'] && $prefs['ntfyTopic'] !== '') {
            try {
                $this->sendNtfy($prefs, $ntfyTitle, $ntfyBody, $tags, $priority, $this->noteLink($note));
                $sent = true;
            } catch (\Throwable $e) {
                $this->logger->warning('Sticky Notes ntfy notification failed', ['exception' => $e, 'uid' => $uid, 'event' => $event]);
            }
        }
        return $sent;
    }

    public function testNtfy(string $uid): void {
        $prefs = $this->getPreferences($uid, true);
        if ($prefs['ntfyTopic'] === '') throw new \RuntimeException('ntfy topic is empty');
        $this->sendNtfy($prefs, 'Sticky Notes', 'Test notification from Sticky Notes.', ['white_check_mark'], 3, $this->url->linkToRouteAbsolute('hc_stickynotes.page.index'));
    }

    public function markDueSent(string $uid, int $noteId, string $event, int $dueAt): void {
        $this->config->setUserValue($uid, Application::APP_ID, sprintf('due_%d_%s', $noteId, $event), (string)$dueAt);
    }

    public function wasDueSent(string $uid, int $noteId, string $event, int $dueAt): bool {
        return $this->config->getUserValue($uid, Application::APP_ID, sprintf('due_%d_%s', $noteId, $event), '') === (string)$dueAt;
    }

    private function sendNtfy(array $prefs, string $title, string $body, array $tags, int $priority, string $clickUrl): void {
        $server = rtrim((string)$prefs['ntfyServer'], '/');
        $rawTopic = (string)$prefs['ntfyTopic'];
        $this->validateTarget($server, $rawTopic, ($prefs['ntfyToken'] ?? '') !== '');
        if ($rawTopic === '') throw new \InvalidArgumentException('ntfy topic is empty');
        $topic = rawurlencode($rawTopic);
        $headers = ['Title' => $title, 'Priority' => (string)$priority, 'Tags' => implode(',', $tags), 'Click' => $clickUrl, 'Content-Type' => 'text/plain; charset=utf-8'];
        if (($prefs['ntfyToken'] ?? '') !== '') $headers['Authorization'] = 'Bearer ' . $prefs['ntfyToken'];
        $response = $this->clientService->newClient()->post($server . '/' . $topic, [
            'headers' => $headers, 'body' => $body, 'timeout' => 10, 'allow_redirects' => false,
        ]);
        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException('ntfy server returned HTTP ' . $status);
        }
    }

    private function noteLink(Note $note): string {
        return $this->url->linkToRouteAbsolute('hc_stickynotes.page.index') . '?note=' . rawurlencode((string)$note->getId());
    }

    private function message(Note $note, string $event, string $actorUid): array {
        $title = trim($note->getTitle()) !== '' ? $note->getTitle() : 'Untitled note';
        return match ($event) {
            self::EVENT_ASSIGNED_USER => ['assigned', [$title, $actorUid], 'Sticky Notes – assigned', 'You were assigned: ' . $title, ['pushpin'], 4],
            self::EVENT_ASSIGNED_GROUP => ['assigned_group', [$title, $actorUid], 'Sticky Notes – group task', 'A task was assigned to your group: ' . $title, ['busts_in_silhouette'], 4],
            self::EVENT_SHARED => ['shared', [$title, $actorUid], 'Sticky Notes – shared', 'A sticky note was shared with you: ' . $title, ['link'], 3],
            self::EVENT_TASK_COMPLETED => ['completed', [$title, $actorUid], 'Sticky Notes – completed', 'Completed: ' . $title, ['white_check_mark'], 3],
            self::EVENT_TASK_REOPENED => ['reopened', [$title, $actorUid], 'Sticky Notes – reopened', 'Reopened: ' . $title, ['arrows_counterclockwise'], 3],
            self::EVENT_DUE_24H => ['due_24h', [$title], 'Sticky Notes – due soon', 'Due within 24 hours: ' . $title, ['clock1'], 3],
            self::EVENT_DUE_1H => ['due_1h', [$title], 'Sticky Notes – due soon', 'Due within 1 hour: ' . $title, ['alarm_clock'], 4],
            self::EVENT_DUE_NOW => ['due_now', [$title], 'Sticky Notes – due now', 'Task is due now: ' . $title, ['rotating_light'], 5],
            default => throw new \InvalidArgumentException('Unknown notification event'),
        };
    }
}
