<?php

namespace App\Domain\Core\Enums;

/**
 * Eventos registrados na auditoria. Os próximos módulos (leads, pagamentos, resultados…)
 * acrescentam os seus casos aqui.
 */
enum AuditEvent: string
{
    case Login = 'auth.login';
    case Logout = 'auth.logout';
    case PasswordChanged = 'auth.password_changed';
    case UserCreated = 'user.created';
    case UserUpdated = 'user.updated';
    case SettingsUpdated = 'settings.updated';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Entrou no painel',
            self::Logout => 'Saiu do painel',
            self::PasswordChanged => 'Trocou a própria senha',
            self::UserCreated => 'Criou usuário',
            self::UserUpdated => 'Alterou usuário',
            self::SettingsUpdated => 'Alterou configurações',
        };
    }
}
