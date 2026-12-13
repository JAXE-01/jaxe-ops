<?php
class UserPreferenceModel extends Model {
    public function get(int $userId, string $key, string $default = ''): string {
        if ($userId <= 0 || $key === '') { return $default; }
        $stmt = $this->db->prepare('SELECT preference_value FROM user_preferences WHERE user_id=:user_id AND preference_key=:preference_key LIMIT 1');
        $stmt->execute(['user_id' => $userId, 'preference_key' => $key]);
        $value = $stmt->fetchColumn();
        return $value === false ? $default : (string) $value;
    }

    public function save(int $userId, string $key, string $value): void {
        if ($userId <= 0 || $key === '' || strlen($key) > 80 || strlen($value) > 255) {
            throw new InvalidArgumentException('Préférence invalide.');
        }
        $stmt = $this->db->prepare('INSERT INTO user_preferences(user_id,preference_key,preference_value) VALUES(:user_id,:preference_key,:preference_value) ON DUPLICATE KEY UPDATE preference_value=VALUES(preference_value)');
        $stmt->execute(['user_id' => $userId, 'preference_key' => $key, 'preference_value' => $value]);
    }
}
