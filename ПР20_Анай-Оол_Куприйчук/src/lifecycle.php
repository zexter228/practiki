<?php
declare(strict_types=1);

/** Карта допустимых переходов статусов */
function status_transitions(): array
{
    return [
        'New'         => ['Review'],
        'Review'      => ['Confirmed', 'Rejected'],
        'Confirmed'   => ['In Progress'],
        'In Progress' => ['Fixed'],
        'Fixed'       => ['Closed', 'In Progress'],   // возврат при повторном сбое
        'Closed'      => [],
        'Rejected'    => [],
    ];
}

/** Какие переходы разрешены конкретной роли */
function role_allowed_transitions(string $role): array
{
    return match ($role) {
        'admin'     => [
            ['New','Review'], ['Review','Confirmed'], ['Review','Rejected'],
            ['Confirmed','In Progress'], ['In Progress','Fixed'],
            ['Fixed','Closed'], ['Fixed','In Progress'],
        ],
        'tester'    => [
            ['New','Review'], ['Review','Confirmed'], ['Review','Rejected'],
            ['Fixed','Closed'], ['Fixed','In Progress'],
        ],
        'developer' => [
            ['Confirmed','In Progress'], ['In Progress','Fixed'],
        ],
        'customer'  => [],
        default     => [],
    };
}

/** Можно ли роли перейти old -> new */
function role_can_transition(string $role, string $old, string $new): bool
{
    if (!in_array($new, status_transitions()[$old] ?? [], true)) {
        return false;
    }
    foreach (role_allowed_transitions($role) as [$o, $n]) {
        if ($o === $old && $n === $new) {
            return true;
        }
    }
    return false;
}

/** Все статусы */
function all_statuses(): array
{
    return ['New', 'Review', 'Confirmed', 'In Progress', 'Fixed', 'Closed', 'Rejected'];
}

/** Человекочитаемый список доступных переходов для роли и текущего статуса */
function available_transitions(string $role, string $currentStatus): array
{
    $result = [];
    foreach (status_transitions()[$currentStatus] ?? [] as $next) {
        if (role_can_transition($role, $currentStatus, $next)) {
            $result[] = $next;
        }
    }
    return $result;
}