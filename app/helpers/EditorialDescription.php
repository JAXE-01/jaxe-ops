<?php
class EditorialDescription {
    private const BOLD = '/\*\*([^*\r\n]+)\*\*/u';

    public static function html(string $value): string {
        $escaped = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return preg_replace(self::BOLD, '<strong>$1</strong>', $escaped) ?? $escaped;
    }

    public static function plain(string $value): string {
        return preg_replace(self::BOLD, '$1', $value) ?? $value;
    }
}
