/** Может ли пользователь редактировать карточку ошибки */
function can_edit_bug(array $bug): bool
{
    $u = current_user();
    if (!$u) return false;
    if ($u['role'] === 'admin') return true;
    return (int)$bug['user_id'] === $u['id'];
}

/** Список пользователей для выбора исполнителя */
function users_all(PDO $pdo): array
{
    return $pdo->query('SELECT id, name, role FROM users ORDER BY name')->fetchAll();
}