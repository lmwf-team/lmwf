<?php

declare(strict_types=1);

namespace LMWF\Session;

use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\Session\Struct\SessionConf;
use RuntimeException;
use UnexpectedValueException;

/**
 * @todo Should be moved to Http? Would make it easier to Http to access the
 * session, but Session does not need to access Http. Besides, Form only
 * relies on Session but does not rely on Http.
 */
final class SessionManager
{
    public const CSRF = 'csrf';

    public const CSRF_N_BYTES = 32;

    public const CURRENT_USERNAME_KEY = "cmu";

    public const CUSTOM_PREFIX = 'custom_';

    public const MESSAGES = 'messages';

    /**
     * @var array<mixed>
     */
    private array $data;

    /**
     * False if the data is not stored in an actual PHP session (CLI, tests).
     */
    private readonly bool $isPhpSession;

    /**
     * @todo Magic string.
     * @param null|array<string, scalar> $data
     */
    public function __construct(SessionConf $conf, ?array $data = null)
    {
        if (null !== $data || 'cli' === php_sapi_name()) {
            $this->isPhpSession = false;
            $this->data = $data ?? [];
        } else {
            $this->isPhpSession = true;
            if (!session_start($conf->toPhpOptions())) {
                throw new RuntimeException(
                    'Could not start the session.',
                    ExceptionCode::SESSION_SESSIONMANAGER_CANNOT_START->value,
                );
            }
            $this->data =& $_SESSION;
        }
    }

    public function getCsrf(): string
    {
        if (key_exists(self::CSRF, $this->data)) {
            $csrf = $this->data[self::CSRF];
            if (!is_string($csrf)) {
                throw new UnexpectedValueException(
                    "Expected session-stored CSRF to be string.",
                    ExceptionCode::SESSION_SESSIONMANAGER_CSRF_IS_NOT_A_STRING->value,
                );
            }
            return $csrf;
        }
        $this->data[self::CSRF] = $csrf = bin2hex(random_bytes(self::CSRF_N_BYTES));
        return $csrf;
    }

    public function getCurrentUsername(): ?string
    {
        if ($this->isUserLoggedIn()) {
            $currentUsername = $this->data[self::CURRENT_USERNAME_KEY];
            if (!is_null($currentUsername) && !is_string($currentUsername)) {
                throw new UnexpectedValueException(
                    "Expected session-stored username to either be a string or a null.",
                    ExceptionCode::SESSION_SESSIONMANAGER_USERNAME_IS_NOT_A_STRING->value,
                );
            }
            return $currentUsername;
        } else {
            return null;
        }
    }

    /**
     * @return ?string Null if the value was never set, or if the session
     * expired since.
     */
    public function getCustom(string $key): ?string
    {
        $value = $this->data[self::CUSTOM_PREFIX . $key] ?? null;
        if (null !== $value && !is_string($value)) {
            throw new UnexpectedValueException(
                "Expected session value with key '$key' to be a string.",
                ExceptionCode::SESSION_SESSIONMANAGER_CUSTOM_VALUE_IS_NOT_A_STRING->value,
            );
        }
        return $value;
    }

    public function isUserLoggedIn(): bool
    {
        return key_exists(self::CURRENT_USERNAME_KEY, $this->data) && null !== $this->data[self::CURRENT_USERNAME_KEY];
    }

    /**
     * Logs the user in. Must be called before sending the response.
     *
     * The session ID and the CSRF token are renewed, so that those known before
     * logging in, potentially by an attacker, cannot be used afterwards.
     */
    public function setCurrentUsername(string $username): void
    {
        $this->renewId();
        unset($this->data[self::CSRF]);
        $this->data[self::CURRENT_USERNAME_KEY] = $username;
    }

    /**
     * Logs the user out and deletes all the data of the session. Must be called
     * before sending the response.
     */
    public function logOut(): void
    {
        $this->data = [];
        $this->renewId();
    }

    public function setCustom(string $key, mixed $value): void
    {
        $this->data[self::CUSTOM_PREFIX . $key] = $value;
    }

    public function addMessage(string $msg): void
    {
        if (key_exists(self::MESSAGES, $this->data)) {
            if (!is_array($this->data[self::MESSAGES]) || !array_is_list($this->data[self::MESSAGES])) {
                throw new UnexpectedValueException(
                    'Expected list of messages in session to be a list.',
                    ExceptionCode::SESSION_SESSIONMANAGER_CANNOT_ADD_MESSAGE_TO_NON_LIST->value,
                );
            }
            $this->data[self::MESSAGES][] = $msg;
        } else {
            $this->data[self::MESSAGES] = [
                $msg,
            ];
        }
    }

    /**
     * @return list<string>
     */
    public function getAndDeleteMessages(): array
    {
        if (key_exists(self::MESSAGES, $this->data)) {
            $msgs = $this->data[self::MESSAGES];
            if (!is_array($msgs) || !array_is_list($msgs)) {
                throw new UnexpectedValueException(
                    "Expected list of messages in session to be a list.",
                    ExceptionCode::SESSION_SESSIONMANAGER_MESSAGES_ARE_NOT_A_LIST->value,
                );
            }
            foreach ($msgs as $msg) {
                if (!is_string($msg)) {
                    throw new UnexpectedValueException(
                        "Expected list of messages in session to only contain strings.",
                        ExceptionCode::SESSION_SESSIONMANAGER_MESSAGE_IS_NOT_A_STRING->value,
                    );
                }
            }
            $this->data[self::MESSAGES] = [];
            return $msgs;
        }

        $this->data[self::MESSAGES] = [];
        return [];
    }

    /**
     * Changes the session ID and deletes the session stored under the old one.
     */
    private function renewId(): void
    {
        if ($this->isPhpSession && !session_regenerate_id(delete_old_session: true)) {
            throw new RuntimeException(
                'Could not renew the session ID.',
                ExceptionCode::SESSION_SESSIONMANAGER_CANNOT_RENEW_ID->value,
            );
        }
    }
}
