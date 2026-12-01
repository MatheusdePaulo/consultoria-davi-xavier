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
    case LeadCreated = 'lead.created';
    case LeadUpdated = 'lead.updated';
    case LeadDeleted = 'lead.deleted';
    case LeadStageChanged = 'lead.stage_changed';
    case LeadStageUndone = 'lead.stage_undone';
    case SaleRegistered = 'sale.registered';
    case DailyEntrySaved = 'daily_entry.saved';
    case GoalsUpdated = 'goals.updated';
    case MetricsImported = 'metrics.imported';
    case MetricsExported = 'metrics.exported';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Entrou no painel',
            self::Logout => 'Saiu do painel',
            self::PasswordChanged => 'Trocou a própria senha',
            self::UserCreated => 'Criou usuário',
            self::UserUpdated => 'Alterou usuário',
            self::SettingsUpdated => 'Alterou configurações',
            self::LeadCreated => 'Cadastrou lead',
            self::LeadUpdated => 'Alterou lead',
            self::LeadDeleted => 'Excluiu lead',
            self::LeadStageChanged => 'Mudou etapa do lead',
            self::LeadStageUndone => 'Desfez etapa do lead',
            self::SaleRegistered => 'Registrou venda',
            self::DailyEntrySaved => 'Salvou registro do dia',
            self::GoalsUpdated => 'Alterou metas do mês',
            self::MetricsImported => 'Importou planilha antiga',
            self::MetricsExported => 'Exportou relatório do mês',
        };
    }
}
